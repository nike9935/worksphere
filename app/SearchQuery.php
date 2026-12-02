<?php
declare(strict_types=1);

final class SearchQueryParser {
    private array $tokens=[];
    private int $position=0;
    private array $parameters=[];
    private const FIELDS=[
        'project'=>['p.project_key','text'],
        'worktype'=>['wt.name','text'],
        'status'=>['s.name','text'],
        'statuscategory'=>['s.category','text'],
        'priority'=>['pr.name','text'],
        'assignee'=>['ua.username','text'],
        'reporter'=>['ur.username','text'],
        'summary'=>['wi.summary','text'],
        'description'=>['wi.description','text'],
        'labels'=>['(SELECT GROUP_CONCAT(wil.label SEPARATOR ",") FROM work_item_labels wil WHERE wil.work_item_id=wi.id)','text'],
        'created'=>['wi.created_at','date'],
        'updated'=>['wi.updated_at','date'],
        'duedate'=>['wi.due_date','date']
    ];

    public static function compile(string $query): array {
        if(strlen($query)>1600) throw new HttpException('Advanced query is too long.');
        $parser=new self();$parser->tokens=$parser->lex($query);if(count($parser->tokens)>300)throw new HttpException('Advanced query has too many parts.');
        if(!$query||!trim($query))throw new HttpException('Enter an advanced query.');
        $sql=$parser->parseOr();if($parser->peek()!==null)throw new HttpException('Unexpected value near "'.$parser->peek()['value'].'".');
        return ['sql'=>$sql,'params'=>$parser->parameters];
    }

    private function lex(string $input): array {
        $tokens=[];$i=0;$length=strlen($input);
        while($i<$length){$c=$input[$i];if(ctype_space($c)){$i++;continue;}
            if($c==='"'||$c==="'"){$quote=$c;$i++;$value='';$closed=false;while($i<$length){$c=$input[$i++];if($c==='\\'&&$i<$length){$value.=$input[$i++];continue;}if($c===$quote){$closed=true;break;}$value.=$c;}if(!$closed)throw new HttpException('A quoted value is missing its closing quote.');$tokens[]=['type'=>'value','value'=>$value];continue;}
            if($i+1<$length&&in_array(substr($input,$i,2),['!=','>=','<='],true)){$tokens[]=['type'=>'symbol','value'=>substr($input,$i,2)];$i+=2;continue;}
            if(str_contains('() ,=<>',$c)){if($c!== ' ')$tokens[]=['type'=>'symbol','value'=>$c];$i++;continue;}
            $rest=substr($input,$i);if(preg_match('/^\d{4}-\d{2}-\d{2}/',$rest,$m)){$tokens[]=['type'=>'value','value'=>$m[0]];$i+=strlen($m[0]);continue;}
            if(preg_match('/^-?\d+[dwmy]/i',$rest,$m)){$tokens[]=['type'=>'value','value'=>$m[0]];$i+=strlen($m[0]);continue;}
            if(preg_match('/^-?\d+(?:\.\d+)?/',$rest,$m)){$tokens[]=['type'=>'value','value'=>$m[0]];$i+=strlen($m[0]);continue;}
            if(preg_match('/^[A-Za-z_][A-Za-z0-9_]*/',$rest,$m)){$tokens[]=['type'=>'word','value'=>$m[0]];$i+=strlen($m[0]);continue;}
            throw new HttpException('Unsupported character in advanced query.');
        }
        return $tokens;
    }

    private function peek(): ?array { return $this->tokens[$this->position]??null; }
    private function take(): array { $token=$this->peek();if($token===null)throw new HttpException('Advanced query ended unexpectedly.');$this->position++;return $token; }
    private function isWord(string $word): bool { $t=$this->peek();return $t!==null&&$t['type']==='word'&&strcasecmp($t['value'],$word)===0; }
    private function acceptWord(string $word): bool { if(!$this->isWord($word))return false;$this->position++;return true; }
    private function expectSymbol(string $symbol): void { $t=$this->take();if($t['type']!=='symbol'||$t['value']!==$symbol)throw new HttpException('Expected "'.$symbol.'" in advanced query.'); }

    private function parseOr(): string { $sql=$this->parseAnd();while($this->acceptWord('OR'))$sql='('.$sql.' OR '.$this->parseAnd().')';return $sql; }
    private function parseAnd(): string { $sql=$this->parseUnary();while($this->acceptWord('AND'))$sql='('.$sql.' AND '.$this->parseUnary().')';return $sql; }
    private function parseUnary(): string { if($this->acceptWord('NOT'))return '(NOT '.$this->parseUnary().')';if($this->peek()&&$this->peek()['type']==='symbol'&&$this->peek()['value']==='('){$this->take();$sql=$this->parseOr();$this->expectSymbol(')');return '('.$sql.')';}return $this->parseCondition(); }

    private function parseCondition(): string {
        $fieldToken=$this->take();if($fieldToken['type']!=='word')throw new HttpException('Expected a supported field name.');$fieldKey=strtolower($fieldToken['value']);if(!isset(self::FIELDS[$fieldKey]))throw new HttpException('Unsupported field "'.$fieldToken['value'].'".');[$column,$kind]=self::FIELDS[$fieldKey];
        if($fieldKey==='labels')return $this->parseLabelCondition();
        if($this->acceptWord('IS')){$negate=$this->acceptWord('NOT');if(!$this->acceptWord('EMPTY'))throw new HttpException('Use IS EMPTY or IS NOT EMPTY.');$empty=$kind==='text'?'('.$column.' IS NULL OR '.$column.'="")':$column.' IS NULL';return $negate?'(NOT '.$empty.')':'('.$empty.')';}
        $negateIn=false;if($this->acceptWord('NOT')){$negateIn=true;if(!$this->acceptWord('IN'))throw new HttpException('Use NOT IN as a condition operator.');$operator='IN';}elseif($this->isWord('IN')){$this->take();$operator='IN';}elseif($this->isWord('CONTAINS')){$this->take();$operator='CONTAINS';}else{$token=$this->take();if($token['type']!=='symbol'||!in_array($token['value'],['=','!=','>','<','>=','<='],true))throw new HttpException('Use a supported comparison operator.');$operator=$token['value'];}
        if($operator==='IN'){$this->expectSymbol('(');$values=[];do{$values[]=$this->parseValue($fieldKey);}while($this->peek()&&$this->peek()['type']==='symbol'&&$this->peek()['value']===','&&$this->take());$this->expectSymbol(')');if(!$values)throw new HttpException('IN requires at least one value.');$marks=[];foreach($values as $value){$marks[]='?';$this->parameters[]=$value;}return '('.$column.($negateIn?' NOT IN (':' IN (').implode(',',$marks).'))';}
        $value=$this->parseValue($fieldKey);if($operator==='CONTAINS'){if($kind!=='text')throw new HttpException('CONTAINS only works with text fields.');$this->parameters[]='%'.$value.'%';return '('.$column.' LIKE ?)';}$this->parameters[]=$value;return '('.$column.' '.$operator.' ?)';
    }

    private function parseLabelCondition(): string {
        $exists='EXISTS (SELECT 1 FROM work_item_labels wil WHERE wil.work_item_id=wi.id AND ';
        if($this->acceptWord('IS')){$negate=$this->acceptWord('NOT');if(!$this->acceptWord('EMPTY'))throw new HttpException('Use IS EMPTY or IS NOT EMPTY.');return $negate?'('.$exists.'1=1))':'(NOT '.$exists.'1=1))';}
        $negate=false;if($this->acceptWord('NOT')){if(!$this->acceptWord('IN'))throw new HttpException('Use NOT IN as a condition operator.');$operator='IN';$negate=true;}elseif($this->acceptWord('IN'))$operator='IN';elseif($this->acceptWord('CONTAINS'))$operator='CONTAINS';else{$t=$this->take();if($t['type']!=='symbol'||!in_array($t['value'],['=','!='],true))throw new HttpException('Labels support =, !=, IN, CONTAINS, and empty checks.');$operator=$t['value'];$negate=$operator==='!=';}
        if($operator==='IN'){$this->expectSymbol('(');$values=[];do{$values[]=$this->parseValue('labels');}while($this->peek()&&$this->peek()['type']==='symbol'&&$this->peek()['value']===','&&$this->take());$this->expectSymbol(')');if(!$values)throw new HttpException('IN requires at least one value.');$this->parameters=array_merge($this->parameters,$values);$condition='wil.label IN ('.implode(',',array_fill(0,count($values),'?')).')';return ($negate?'(NOT ':'(').$exists.$condition.'))';}
        $value=$this->parseValue('labels');$condition=$operator==='CONTAINS'?'wil.label LIKE ?':'wil.label = ?';if($operator==='CONTAINS')$value='%'.$value.'%';$this->parameters[]=$value;return ($negate?'(NOT ':'(').$exists.$condition.'))';
    }

    private function parseValue(string $fieldKey): string {
        $t=$this->take();if($t['type']==='symbol')throw new HttpException('Expected a query value.');$value=(string)$t['value'];
        if($t['type']==='word'&&$this->peek()&&$this->peek()['type']==='symbol'&&$this->peek()['value']==='('&&in_array(strtolower($value),['currentuser','today','startofday','endofday'],true)){$this->take();$this->expectSymbol(')');$fn=strtolower($value);if($fn==='currentuser'){if(!in_array($fieldKey,['assignee','reporter'],true))throw new HttpException('currentUser() is supported only for assignee and reporter.');return (string)Auth::user()['username'];}$now=new DateTimeImmutable('now');return match($fn){'today'=>$now->format('Y-m-d'),'startofday'=>$now->setTime(0,0)->format('Y-m-d H:i:s'),'endofday'=>$now->setTime(23,59,59)->format('Y-m-d H:i:s')};}
        if(preg_match('/^([+-]?\d+)([dwmy])$/i',$value,$m)){$n=(int)$m[1];$unit=strtolower($m[2]);$interval=match($unit){'d'=>'days','w'=>'weeks','m'=>'months','y'=>'years'};$delta=($n<0?'-':'+').abs($n).' '.$interval;$value=(new DateTimeImmutable('today'))->modify($delta)->format('Y-m-d');}
        return $value;
    }
}

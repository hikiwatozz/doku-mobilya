<?php
declare(strict_types=1);

function regex2b(string $pattern, string $text): bool
{
    return preg_match('~(*UCP)'.$pattern.'~u', $text) === 1;
}

function mood2b(bool $positive, bool $negative): string
{
    if ($positive && $negative) {
        return 'karisik';
    }
    return $positive ? 'olumlu' : ($negative ? 'olumsuz' : 'notr');
}

function clauseScores2b(string $fold, array $model): array
{
    $patterns = $model['patterns'];
    $parts = preg_split('~(*UCP)'.$patterns['split'].'~u', $fold, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $parts = array_values(array_filter(array_map('trim',$parts), static fn(string $p): bool =>
        $p !== '' && (!regex2b($patterns['history'],$p) || regex2b($patterns['now'],$p))));
    $scores = [-1e5,-1e5];
    if (count($parts)<2 || regex2b($patterns['fixed'],$fold)) {
        return $scores;
    }
    foreach ($parts as $part) {
        $p = regex2b($patterns['pos'],$part);
        $n = regex2b($patterns['neg'],$part);
        if (regex2b($patterns['negated_positive'],$part)) {
            $p=false;
            $n=true;
        }
        if (regex2b($patterns['negated_fault'],$part)) {
            $p=true;
        }
        $a=score7b($part,$model['tasks']['yargi'],$model['maps']);
        $scores[0]=max($scores[0],$a[0]-($p ? 0 : .25));
        $scores[1]=max($scores[1],$a[1]-($n ? 0 : .25));
    }
    return $scores;
}

function outputs2b(string $mood, array $topics, array $complaints, array $model): array
{
    $k=[];$s=[];
    foreach ($model['categories'] as $i=>$name) {
        if ($complaints[$i] > $model['params']['sikayetler']['thresholds'][$i]) {
            $s[]=$name;
        }
        if ($topics[$i] > $model['params']['kategoriler']['thresholds'][$i] || in_array($name,$s,true)) {
            $k[]=$name;
        }
    }
    sort($k,SORT_STRING);
    sort($s,SORT_STRING);
    return ['duygu'=>$mood,'kategoriler'=>$k,'sikayetler'=>$s];
}

function prediction2b(string $text, array $model, string $method): array
{
    $fold=norm7b($text,'fold',$model['maps']);
    preg_match_all('/[\p{L}\p{N}_]+/u',$fold,$matches);
    $canonical=implode(' ',$matches[0]);
    if ($canonical==='') {
        $empty=['duygu'=>'notr','kategoriler'=>[],'sikayetler'=>[]];
        if ($method!=='yeni_hibrit') {
            return $empty;
        }
    }
    $tasks=$model['tasks'];
    $cat=score7b($text,$tasks['kategoriler'],$model['maps']);
    $claim=score7b($text,$tasks['sikayetler'],$model['maps']);
    if ($method==='7b2' || $method==='yeni_hibrit') {
        $mood=score7b($text,$tasks['duygu'],$model['maps']);
        $maximum=array_search(max($mood),$mood,true);
        $moodLabel=$model['labels'][$maximum];
        if ($method==='7b2') {
            return outputs2b($moodLabel,$cat,$claim,$model);
        }
    }
    $bits=score7b($text,$tasks['kanit'],$model['maps']);
    $name=$method==='kanit' ? 'kanit':'yargi_kanit';
    if ($name==='yargi_kanit') {
        $clauses=clauseScores2b($fold,$model);
        $offset=$model['params'][$name]['offset'];
        $bits=[max($bits[0],$clauses[0]-$offset),max($bits[1],$clauses[1]-$offset)];
    }
    $t=$model['params'][$name]['thresholds'];
    $bitMood=mood2b($bits[0]>$t[0],$bits[1]>$t[1]);
    if ($method!=='yeni_hibrit') {
        return outputs2b($bitMood,$cat,$claim,$model);
    }
    $ml=$empty ?? outputs2b($moodLabel,$cat,$claim,$model);
    if (isset($empty)) {
        $bitMood='notr';
    }
    $rule=yorumAnalizEt($text);
    $policy=$model['policy'];
    rsort($mood,SORT_NUMERIC);
    $gap=$mood[0]-$mood[1];
    $isStrong=regex2b($model['patterns']['strong'],$canonical);
    $guard=in_array($rule['duygu'],['olumsuz','karisik'],true) && ($isStrong || $rule['sikayetler']);
    $isFact=regex2b('\A(?:'.$model['patterns']['fact'].')\z',$canonical);
    $diff=$rule['duygu']!==$ml['duygu'];
    $useRule=($isFact && $rule['duygu']==='notr') ||
        ($guard && in_array($ml['duygu'],['notr','olumlu'],true)) ||
        ($diff && $gap<$policy['gap'] && ($rule['duygu']!=='notr' || $bitMood==='notr'));
    $selected=$useRule ? $rule:$ml;
    if (!$useRule && $diff && $rule['duygu']==='notr' && $policy['notr'] && $bitMood==='notr') {
        $selected['duygu']='notr';
    }
    if (($guard && $policy['topla']) || ($isStrong && $rule['sikayetler'])) {
        $selected['sikayetler']=array_values(array_unique(array_merge($selected['sikayetler'],$rule['sikayetler'])));
        $selected['kategoriler']=array_values(array_unique(array_merge($selected['kategoriler'],$selected['sikayetler'])));
    }
    sort($selected['kategoriler'],SORT_STRING);
    sort($selected['sikayetler'],SORT_STRING);
    return $selected;
}

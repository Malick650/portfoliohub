<?php
/**
 * Variables lues dans une fonction mais jamais définies ni transmises (« use » oublié), 26/12/2026.
 * Ce défaut ne se voit qu'à l'exécution : l'enregistrement d'un portfolio existant répondait « erreur 500 ».
 * Chargé par tests/cv-studio/run.php. Lecture seule du code, sans base ni réseau.
 */

function variablesIndefinies(string $dossier): array
{
$fautes = [];
$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier,FilesystemIterator::SKIP_DOTS));
foreach($it as $f){if($f->getExtension()!='php')continue;$T=token_get_all(file_get_contents($f));$T=array_values(array_filter($T,fn($t)=>!is_array($t)||!in_array($t[0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT])));$n=count($T);$pile=[];$prof=0;
 for($i=0;$i<$n;$i++){$t=$T[$i];$c=is_array($t)?$t[1]:$t;
  if(is_array($t)&&($t[0]==T_FUNCTION||$t[0]==T_FN)){ $fn=$t[0]==T_FN;$def=['$this'=>1];$j=$i+1;while($T[$j]!=='(')$j++;$p=0;$dep=$j;
    do{ $x=$T[$j]; if($x==='(')$p++; if($x===')')$p--; if(is_array($x)&&$x[0]==T_VARIABLE)$def[$x[1]]=1; $j++; if($p==0&&is_array($T[$j]??0)&&$T[$j][0]==T_USE){$j++;continue;} }while($p>0||(($T[$j]??'')==='('));
    if($fn){ $h=end($pile); if($h!==false)foreach($def as $k=>$_)$pile[count($pile)-1]['def'][$k]=1; $i=$j; continue; }
    while($T[$j]!=='{'&&$T[$j]!==';')$j++; if($T[$j]===';'){$i=$j;continue;}
    $pile[]=['def'=>$def,'use'=>[],'prof'=>$prof,'dyn'=>false];
    // variables du use lues dans la portée parente
    for($k=$i;$k<$j;$k++)if(is_array($T[$k])&&$T[$k][0]==T_USE)for($m=$k;$m<$j&&$T[$m]!==')';$m++)if(is_array($T[$m])&&$T[$m][0]==T_VARIABLE&&count($pile)>1){ $ref=is_array($T[$m-1])?$T[$m-1][1]==='&':$T[$m-1]==='&'; $q=count($pile)-2; if($ref)$pile[$q]['def'][$T[$m][1]]=1; else $pile[$q]['use'][$T[$m][1]]??=$T[$m][2];}
    $prof++;$i=$j;continue; }
  if($c==='{'||$c==='${'||(is_array($t)&&$t[0]==T_CURLY_OPEN)){$prof++;continue;}
  if($c==='}'){$prof--;$h=end($pile);if($h!==false&&$h['prof']==$prof){array_pop($pile);if(!$h['dyn'])foreach($h['use'] as $v=>$l)if(!isset($h['def'][$v]))$fautes[] = basename((string) $f) . ":$l $v";}continue;}
  if(!$pile)continue;$h=&$pile[count($pile)-1];
  if(is_array($t)&&in_array($t[0],[T_INCLUDE,T_REQUIRE,T_INCLUDE_ONCE,T_REQUIRE_ONCE])||(is_array($t)&&$c=='extract'))$h['dyn']=true;
  if(is_array($t)&&$t[0]==T_VARIABLE&&$c[1]!='_'){ if(is_array($T[$i-1])&&$T[$i-1][0]==T_DOUBLE_COLON)continue;
    $a=$T[$i+1]??'';$b=$T[$i-1];$as=$a==='='||(is_array($a)&&in_array($a[0],[T_COALESCE_EQUAL]))||(is_array($b)&&in_array($b[0],[T_AS,T_STATIC,T_GLOBAL,T_DOUBLE_ARROW]))||(is_array($b)&&$b[1]==='&')||$b==='&';
    if(is_array($b)&&in_array($b[0],[T_STRING,T_NAME_FULLY_QUALIFIED,T_NAME_QUALIFIED]))$as=true; // catch (X $e)
    // isset / ??  tolérés ; destructuration [$a,$b] = 
    $tol=(is_array($a)&&$a[0]==T_COALESCE)||$as; if(!$tol){$q=$i;$d=0;while($q>0&&$q>$i-40){$x=$T[$q];if($x===']'||$x===')')$d++;if($x==='['||$x==='('){if($d==0)break;$d--;}if($x===';'||$x==='{')break;$q--;} $prev=$T[$q-1]??'';
       if(is_array($prev)&&in_array($prev[0],[T_ISSET,T_EMPTY,T_LIST,T_UNSET]))$tol=true; if(($T[$q]??'')==='['){ $r=$i;$d=0;while($r<$n){if($T[$r]==='[')$d++;if($T[$r]===']'){if($d==0)break;$d--;}$r++;} $y=$T[$r+1]??'';if($y==='='||(is_array($prev)&&in_array($prev[0],[T_AS,T_DOUBLE_ARROW])))$tol=true;} if(is_array($prev)&&in_array($prev[1],['preg_match','preg_match_all','exec','openssl_sign','curl_multi_exec','similar_text','str_replace','getimagesizefromstring','openssl_private_encrypt','flock','fsockopen','openssl_pkey_export']))$tol=true; }
    if($tol)$h['def'][$c]=1; else $h['use'][$c]??=$t[2]; }
  unset($h); } }

return array_values(array_filter($fautes, fn ($f) => ! preg_match('/\$(GLOBALS)$|^admin_layout\.php:\d+ \$dynamicAppName$|^AiModels\.php:\d+ \$t(in|out)$/', $f)));   // global à plusieurs noms, listes imbriquées : lus à tort
}

group('Variables définies avant usage', function () {
    $tmp = sys_get_temp_dir() . '/ph-vars-' . bin2hex(random_bytes(4));
    mkdir($tmp);
    file_put_contents($tmp . '/a.php', '<?php function f($a) { $oubli = 1; $ok = 2; return run(function () use ($ok) { return $ok + $oubli; }); }');
    $vu = variablesIndefinies($tmp);
    @unlink($tmp . '/a.php'); @rmdir($tmp);
    ok(count($vu) === 1 && str_contains($vu[0], '$oubli'), 'le contrôle repère un « use » oublié');
    $f = variablesIndefinies(dirname(__DIR__, 2) . '/app');
    ok($f === [], 'aucune variable non définie dans app/' . ($f ? ' : ' . implode(', ', array_slice($f, 0, 5)) : ''));
});

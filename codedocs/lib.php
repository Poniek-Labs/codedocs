<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_name('codedocs_session'); session_start(); }
define('STORE', __DIR__.'/storage');
function read_json($file,$fallback){$p=STORE.'/'.$file;if(!is_file($p))return $fallback;$v=json_decode(file_get_contents($p),true);return is_array($v)?$v:$fallback;}
function write_json($file,$data){$p=STORE.'/'.$file;$tmp=$p.'.tmp';file_put_contents($tmp,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX);rename($tmp,$p);}
function settings(){
	$defaults=[
		'name'=>'CODE//DOCS',
		'description'=>'Technical documentation, clearly written.',
		'custom_css'=>'',
		'logo'=>'',
		'homepage'=>'',
		'footer'=>'',
		'font'=>'DM Sans',
		'colors'=>['accent'=>'#b6f36b','background'=>'#0b0d0c','panel'=>'#101311','text'=>'#e8eee9','muted'=>'#89948c']
	];
	$saved=read_json('settings.json',[]);
	$value=array_replace($defaults,$saved);
	$value['colors']=array_replace($defaults['colors'],is_array($saved['colors']??null)?$saved['colors']:[]);
	return $value;
}
function safe_color($value,$fallback){return preg_match('/^#[0-9a-fA-F]{6}$/',(string)$value)?strtolower($value):$fallback;}
function documents(){return read_json('documents.json',[]);}
function logged_in(){return !empty($_SESSION['admin']);}
function require_login(){if(!logged_in()){header('Location: admin.php');exit;}}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verify_csrf(){if(!hash_equals(csrf(),$_POST['csrf']??'')){http_response_code(403);exit('Invalid request token. Please go back and try again.');}}
function slugify($s){$s=strtolower(trim($s));$s=preg_replace('/[^a-z0-9]+/','-',$s);return trim($s,'-')?:'untitled';}
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}

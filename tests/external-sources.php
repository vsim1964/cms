<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../core/http.php';
require __DIR__.'/../modules/types/model.php';
require __DIR__.'/../modules/types/view.php';
function check(bool $ok,string $label): void {if(!$ok){fwrite(STDERR,"FAIL: $label\n");exit(1);}echo "OK: $label\n";}
check(external_source_line('Nöth W. Semiotics — https://doi.org/10.1017/9780511842788.041')==='<a href="https://doi.org/10.1017/9780511842788.041" rel="nofollow noreferrer">Nöth W. Semiotics</a>','named source');
check(external_source_line('https://example.org/')==='<a href="https://example.org/" rel="nofollow noreferrer">https://example.org/</a>','bare URL');
check(external_source_line('Text <script>')==='Text &lt;script&gt;','escape text');
check(external_source_line('Name — javascript:alert(1)')==='Name — javascript:alert(1)','unsafe scheme not linked');
check(substr_count(external_source_line('See https://example.org/a and https://example.org/b'),'<a href=')===2,'two addresses');
check(str_contains(external_source_line('Name — https://example.org/?a=1&b=2'),'a=1&amp;b=2'),'escape href');
check(str_ends_with(external_source_line('Name — https://example.org/.'),'</a>.'),'sentence punctuation');

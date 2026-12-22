<?php

declare(strict_types=1);

use Plandalf\SyliusPlugin\Markup;

require __DIR__ . '/../src/Markup.php';

function check(bool $condition): void
{
    if (!$condition) {
        throw new RuntimeException('Failure on line ' . debug_backtrace()[0]['line']);
    }
}

foreach (['evilplandalf.dev','plandalf.dev','x.plandalf.dev:443','x.plandalf.dev/','https://admin.plandalf.dev','x..plandalf.dev','-x.plandalf.dev','x.plandalf.dev" onload="x',str_repeat('x',64).'.plandalf.dev',null] as $host) {
    check(!Markup::validHost($host));
}
check(Markup::validHost('admin.plandalf.dev'));
check(Markup::validHost('a.shop-2.plandalf.dev'));
check(Markup::slug('https://shop.plandalf.dev/c/foo-B_1/?a=b') === 'foo-B_1');
foreach (['button','timer','checkout'] as $type) {
    check(Markup::render($type, ['slug'=>'"><script>'], 'test') === '');
}
foreach (['modal','bottom','slideout','fullscreen'] as $frame) {
    $html = Markup::render('button',['slug'=>'course','label'=>'<img onerror="x">','size'=>'" onclick="','frame'=>$frame,'timer'=>'deadline','align'=>'end'],'test');
    check(!str_contains($html,'<img') && str_contains($html,'&lt;img') && !str_contains($html,' onclick="'));
    check(str_contains($html,'data-plandalf-frame="'.$frame.'"') && str_contains($html,'data-plandalf-apply-promo="deadline"'));
    check(str_contains($html,'text-end') && str_contains($html,'data-plandalf-mode="test"'));
}
check(Markup::render('timer',['slug'=>'end','show'=>'bar'],'live') === '<div data-plandalf-promo="end" data-plandalf-frame="bar"></div>');
check(str_contains(Markup::render('checkout',['slug'=>'course','mode'=>'test'],'live'), 'style="isolation: isolate" data-plandalf-mount="course" data-plandalf-mode="test"'));
echo "Markup checks passed\n";

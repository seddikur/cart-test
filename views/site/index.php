<?php

/** @var yii\web\View $this */

$this->title = 'Корзина';
?>
<div id="app"></div>
<?php
$this->registerCssFile('@web/css/cart.css');
$this->registerJsFile('@web/js/cart.js', [
    'type' => 'module',
    'position' => yii\web\View::POS_END,
]);

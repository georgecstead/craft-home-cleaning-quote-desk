<?php

namespace georgecstead\homecleaningquotedesk\assets;

use craft\web\AssetBundle;

class HomeCleaningQuoteDeskAsset extends AssetBundle
{
    public function init(): void
    {
        $this->sourcePath = __DIR__ . '/dist';
        $this->css = ['home-cleaning-quote-desk.css'];
        $this->js = ['home-cleaning-quote-desk.js'];
        parent::init();
    }
}

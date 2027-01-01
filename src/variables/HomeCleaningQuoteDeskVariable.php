<?php

namespace georgecstead\homecleaningquotedesk\variables;

use Craft;
use georgecstead\homecleaningquotedesk\assets\HomeCleaningQuoteDeskAsset;
use georgecstead\homecleaningquotedesk\Plugin;
use georgecstead\homecleaningquotedesk\services\HomeCleaningQuoteDesk;
use Twig\Markup;

class HomeCleaningQuoteDeskVariable
{
    /** Full plugin config (clean types, frequencies, extras, pricing). */
    public function config(): array
    {
        return Plugin::getInstance()->getSettings()->toConfig();
    }

    /**
     * Build a home-cleaning estimate enquiry server-side, same logic
     * as the widget. This takes no payment and makes no booking — the
     * business confirms the final price after checking the home.
     *
     * {{ craft.homeCleaningQuote.calculate({cleanTypeHandle: 'regular',
     *    frequencyHandle: 'every-2-weeks', bedrooms: 3, bathrooms: 2,
     *    preferredDate: '2027-01-06'}) }}
     */
    public function calculate(array $input = []): array
    {
        return HomeCleaningQuoteDesk::calculate($this->config(), $input);
    }

    /**
     * Render the home cleaning quote desk widget.
     * Options: heading, intro, idPrefix.
     *
     * {{ craft.homeCleaningQuote.render() }}
     */
    public function render(array $options = []): Markup
    {
        $view = Craft::$app->getView();
        $view->registerAssetBundle(HomeCleaningQuoteDeskAsset::class);
        $config = $this->config();

        $html = $view->renderTemplate('home-cleaning-quote-desk/widget', [
            'config' => $config,
            'heading' => $options['heading'] ?? 'Get a cleaning estimate',
            'intro' => $options['intro'] ?? 'Tell us about your home and how often you '
                . 'would like cleaning, then send us the estimate enquiry — we confirm '
                . 'the final price after checking the home.',
            'idPrefix' => $options['idPrefix'] ?? 'home-cleaning-quote-desk',
        ]);

        return new Markup($html, Craft::$app->charset);
    }
}

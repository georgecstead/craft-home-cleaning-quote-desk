<?php

namespace georgecstead\homecleaningquotedesk;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterTemplateRootsEvent;
use craft\web\twig\variables\CraftVariable;
use craft\web\View;
use georgecstead\homecleaningquotedesk\models\Settings;
use georgecstead\homecleaningquotedesk\variables\HomeCleaningQuoteDeskVariable;
use yii\base\Event;

/**
 * Home Cleaning Quote Desk — instant home-cleaning estimate enquiries
 * for Craft CMS, without Craft Commerce or cleaning SaaS. No payment
 * is taken and no booking is made: the business confirms the final
 * price after checking the home. No visitor data is stored and the
 * widget makes no external requests.
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';
    public bool $hasCpSettings = true;
    public bool $hasCpSection = false;

    public static function config(): array
    {
        return ['components' => []];
    }

    public function init(): void
    {
        parent::init();

        // Site template root so the widget renders on the front end
        // (Craft only auto-registers the CP template root for plugins).
        Event::on(
            View::class,
            View::EVENT_REGISTER_SITE_TEMPLATE_ROOTS,
            function (RegisterTemplateRootsEvent $event): void {
                $event->roots['home-cleaning-quote-desk'] = $this->getBasePath() . DIRECTORY_SEPARATOR . 'templates';
            }
        );

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function (Event $event): void {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('homeCleaningQuote', HomeCleaningQuoteDeskVariable::class);
            }
        );
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate(
            'home-cleaning-quote-desk/settings',
            ['settings' => $this->getSettings()]
        );
    }
}

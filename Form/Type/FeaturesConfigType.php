<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Form\Type;

use Mautic\CoreBundle\Form\Type\YesNoButtonGroupType;
use Mautic\EmailBundle\Validator\MultipleEmailsValid;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\Config;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ButtonType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Throwable;

/**
 * Maps to Integration::getFeatureSettings() under key {@see Config::FEATURE_SETTINGS_INTEGRATION_SUBKEY}.
 */
final class FeaturesConfigType extends AbstractType
{
    public function __construct(
        private readonly Config $config,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event): void {
            $data = $event->getData();
            if (!\is_array($data)) {
                $data = [];
            }
            if (!\array_key_exists(Config::FEATURE_ADMIN_FAILURE_ALERTS, $data)) {
                $data[Config::FEATURE_ADMIN_FAILURE_ALERTS] = 1;
            }
            if (!\array_key_exists(Config::FEATURE_FAILURE_ALERT_EMAILS, $data)) {
                $data[Config::FEATURE_FAILURE_ALERT_EMAILS] = '';
            }
            try {
                $this->config->ensureHttpRunToken();
            } catch (Throwable) {
                // Integration may not be persisted yet while opening the modal the first time.
            }
            $event->setData($data);
        });

        $builder->add(
            Config::FEATURE_ADMIN_FAILURE_ALERTS,
            YesNoButtonGroupType::class,
            [
                'label' => 'mautic.cron.orchestrator.features.admin_failure_alerts',
                'help' => 'mautic.cron.orchestrator.features.admin_failure_alerts.help',
                'translation_domain' => 'messages',
                'label_attr' => ['class' => 'control-label'],
            ]
        );

        $builder->add(
            Config::FEATURE_FAILURE_ALERT_EMAILS,
            TextareaType::class,
            [
                'label' => 'mautic.cron.orchestrator.features.failure_alert_emails',
                'help' => 'mautic.cron.orchestrator.features.failure_alert_emails.help',
                'required' => false,
                'translation_domain' => 'messages',
                'label_attr' => ['class' => 'control-label'],
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 3,
                    'placeholder' => 'admin@example.com, ops@example.com',
                    'data-show-on' => '{"integration_featuresettings_integration_admin_failure_alerts_1":"checked"}',
                ],
                'constraints' => [
                    new MultipleEmailsValid(),
                ],
            ]
        );

        $httpRunUrl = '';
        try {
            $token = $this->config->ensureHttpRunToken();
            $httpRunUrl = $this->urlGenerator->generate(
                'mautic_cron_orchestrator_public_run',
                ['token' => $token],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );
        } catch (Throwable) {
            $httpRunUrl = '';
        }

        $builder->add(
            'http_run_url',
            TextType::class,
            [
                'label' => 'mautic.cron.orchestrator.features.http_run_url',
                'help' => 'mautic.cron.orchestrator.features.http_run_url.help',
                'required' => false,
                'mapped' => false,
                'translation_domain' => 'messages',
                'label_attr' => ['class' => 'control-label'],
                'data' => $httpRunUrl,
                'attr' => [
                    'class' => 'form-control',
                    'readonly' => true,
                    'id' => 'cron-orchestrator-http-run-url',
                    'onclick' => 'this.setSelectionRange(0, this.value.length);',
                ],
            ]
        );

        $regenerateUrl = $this->urlGenerator->generate('mautic_cron_orchestrator_regenerate_http_token');
        $builder->add(
            'regenerate_http_run_token',
            ButtonType::class,
            [
                'label' => 'mautic.cron.orchestrator.features.http_run_url.regenerate',
                'mapped' => false,
                'translation_domain' => 'messages',
                'attr' => [
                    'class' => 'btn btn-default btn-sm mt-xs',
                    'data-url' => $regenerateUrl,
                    'onclick' => "return (function(btn){btn.disabled=true;mQuery.ajax({url:btn.getAttribute('data-url'),type:'POST',dataType:'json',headers:{'X-CSRF-Token':(typeof mauticAjaxCsrf!=='undefined'?mauticAjaxCsrf:'')},success:function(r){var i=document.getElementById('cron-orchestrator-http-run-url');if(i&&r&&r.url){i.value=r.url;}btn.disabled=false;},error:function(){btn.disabled=false;}});return false;})(this);",
                ],
            ]
        );
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }
}

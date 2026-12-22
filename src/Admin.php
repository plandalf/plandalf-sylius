<?php

declare(strict_types=1);

namespace Plandalf\SyliusPlugin;

use Sylius\Bundle\UiBundle\Menu\Event\MenuBuilderEvent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class Admin extends AbstractController
{
    private const TYPES = ['button' => 'Buy button', 'checkout' => 'Checkout on the page', 'timer' => 'Deadline timer'];

    private const PLACES = ['home' => 'Home page', 'product' => 'Product page', 'footer' => 'Above the footer', 'twig' => 'Twig template'];

    private const MODES = ['Live' => 'live', 'Test' => 'test'];

    private const MODE_HELP = "Add your site's address in Plandalf under Settings > Advanced > Test domains and connect a Stripe test account. Without both the checkout is live even when you choose Test.";

    private const TIMER_HELP = "Deadline timers need your shop's own Plandalf host.";

    public function menu(MenuBuilderEvent $event): void
    {
        $menu = $event->getMenu();
        ($menu->getChild('configuration') ?? $menu)->addChild('plandalf', ['route' => 'plandalf_admin'])->setLabel('Plandalf');
    }

    public function page(Request $request, Store $store, int $channel, string $action, string $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMINISTRATION_ACCESS');
        $channels = $store->channels();
        if ($channel === 0 && $channels !== []) {
            return $this->redirectToRoute('plandalf_admin', ['channel' => array_key_first($channels)]);
        }
        if (!isset($channels[$channel])) {
            throw $this->createNotFoundException('Choose an existing channel.');
        }
        $rows = $store->read($channel);
        $settings = $rows['settings'] ?? ['host' => Markup::HOST, 'mode' => 'live', 'sitewide' => false];
        unset($rows['settings']);
        $kind = (string) ($rows[$id]['kind'] ?? $request->query->getString('kind', 'button'));
        if (!isset(self::TYPES[$kind]) || ($id !== 'new' && !isset($rows[$id])) || ($action === 'delete' && $id === 'new')) {
            throw $this->createNotFoundException();
        }
        $data = $action === 'settings' ? $settings : ($rows[$id] ?? [
            'kind' => $kind, 'slug' => '', 'label' => 'Buy now', 'mode' => 'inherit', 'place' => 'home', 'product' => '',
            'frame' => 'modal', 'show' => 'inline', 'align' => 'start', 'timer' => '', 'size' => 'standard', 'enabled' => true,
        ]);
        $builder = $this->createFormBuilder($data, ['csrf_protection' => true, 'csrf_token_id' => "plandalf-$channel-$action-$id-$kind", 'translation_domain' => false]);
        if ($action === 'settings') {
            $builder->add('host', TextType::class, ['label' => 'Plandalf host', 'help' => 'Enter a subdomain of plandalf.dev without a protocol, port or path. ' . self::TIMER_HELP])
                ->add('mode', ChoiceType::class, ['label' => 'Default mode', 'choices' => self::MODES, 'help' => self::MODE_HELP])
                ->add('sitewide', CheckboxType::class, ['label' => 'Load on every page', 'required' => false]);
        } elseif ($action === 'edit') {
            $this->fields($builder, $kind);
        }
        $form = $builder->getForm()->handleRequest($request);
        if ($form->isSubmitted()) {
            foreach ($form as $field) {
                if ($field->getData() === null && $field->isRequired()) {
                    $field->addError(new FormError('Enter or select a value for this field.'));
                }
            }
            $values = $data;
            foreach ($form as $name => $field) {
                $value = $field->getData();
                $values[$name] = is_string($value) || is_bool($value) ? $value : '';
            }
            if ($action === 'settings' && !Markup::validHost($values['host'])) {
                $form->get('host')->addError(new FormError(Markup::HOST_ERROR));
            }
            if ($action === 'edit') {
                foreach (['slug', 'timer'] as $field) {
                    if ($field === 'timer' && $values[$field] === '') {
                        continue;
                    }
                    $values[$field] = Markup::slug($values[$field]);
                    if ($values[$field] === '') {
                        $form->get($field)->addError(new FormError('Enter a slug using letters, numbers, underscores or hyphens.'));
                    }
                }
                if ($kind === 'button' && trim((string) $values['label']) === '') {
                    $form->get('label')->addError(new FormError('Enter button text such as Buy now.'));
                }
            }
            if ($form->isValid()) {
                $slot = $action === 'settings' ? 'settings' : ($id === 'new' ? bin2hex(random_bytes(8)) : $id);
                $store->save($channel, $slot, $action === 'delete' ? null : $values);

                return $this->redirectToRoute('plandalf_admin', ['channel' => $channel], 303);
            }
        }

        return $this->render('@PlandalfPlugin/admin.html.twig', [
            'form' => $form->createView(), 'channels' => $channels, 'channel' => $channel, 'rows' => $rows, 'action' => $action,
            'types' => self::TYPES, 'places' => self::PLACES, 'kind' => $kind, 'id' => $id,
        ]);
    }

    /** @param FormBuilderInterface<mixed> $builder */
    private function fields(FormBuilderInterface $builder, string $kind): void
    {
        $timer = $kind === 'timer';
        $builder->add('slug', TextType::class, ['label' => $timer ? 'Deadline timer slug' : 'Checkout slug or link', 'help' => $timer ? self::TIMER_HELP : null]);
        if ($kind === 'button') {
            $builder->add('label', TextType::class, ['label' => 'Button text']);
        }
        if (!$timer) {
            $builder->add('mode', ChoiceType::class, ['label' => 'Checkout mode', 'choices' => ['Shop default' => 'inherit'] + self::MODES, 'help' => self::MODE_HELP]);
        } else {
            $builder->add('show', ChoiceType::class, ['label' => 'Shows as', 'choices' => ['In the page' => 'inline', 'Floating bar' => 'bar', 'Strip at the top of the page' => 'banner']]);
        }
        if ($kind === 'button') {
            $builder->add('frame', ChoiceType::class, ['label' => 'Opens as', 'choices' => ['Centred box' => 'modal', 'Panel from the side' => 'slideout', 'Sheet from the bottom' => 'bottom', 'Full screen' => 'fullscreen']])
                ->add('align', ChoiceType::class, ['label' => 'Alignment', 'choices' => ['Left' => 'start', 'Centre' => 'center', 'Right' => 'end']])
                ->add('size', ChoiceType::class, ['label' => 'Checkout size', 'choices' => ['Standard' => 'standard', 'Compact' => 'compact', 'Wide' => 'wide', 'Full screen' => 'fullscreen'], 'help' => 'For a checkout that opens as a centred box.'])
                ->add('timer', TextType::class, ['label' => 'Deadline timer slug to apply (optional)', 'help' => self::TIMER_HELP, 'required' => false]);
        }
        $builder->add('place', ChoiceType::class, ['label' => 'Place', 'choices' => array_flip(self::PLACES)])
            ->add('product', TextType::class, ['label' => 'Product code (optional)', 'help' => 'For Product page only. Leave blank for every product.', 'required' => false])
            ->add('enabled', CheckboxType::class, ['label' => 'Enabled', 'required' => false]);
    }
}

<?php

namespace AutomatioResearch;

use Laminas\EventManager\Event;
use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\Form\Element\MultiCheckbox;
use Laminas\Form\Element\Password;
use Laminas\Form\Form;
use Laminas\Mvc\Controller\AbstractController;
use Laminas\Mvc\MvcEvent;
use Laminas\ServiceManager\ServiceLocatorInterface;
use Laminas\View\Renderer\PhpRenderer;
use Omeka\Module\AbstractModule;
use Omeka\Permissions\Acl;

require_once __DIR__ . '/lib/autoload.php';

class Module extends AbstractModule
{
    const CONTROLLER = 'AutomatioResearch\Controller\Admin\Index';

    public function getConfig()
    {
        return include __DIR__ . '/config/module.config.php';
    }

    public function onBootstrap(MvcEvent $event)
    {
        parent::onBootstrap($event);
        $services = $this->getServiceLocator();
        $roles = $services->get(Access::class)->roles();
        if ($roles) {
            $services->get('Omeka\Acl')->allow($roles, self::CONTROLLER);
        }
    }

    public function uninstall(ServiceLocatorInterface $services)
    {
        $settings = $services->get('Omeka\Settings');
        $settings->delete(Access::KEY);
        $settings->delete(Access::ROLES);
    }

    public function attachListeners(SharedEventManagerInterface $events)
    {
        $events->attach('Omeka\Controller\Admin\Item', 'view.show.page_actions', [$this, 'showButton']);
    }

    public function showButton(Event $event)
    {
        $view = $event->getTarget();
        if ($view->userIsAllowed(self::CONTROLLER, 'index')) {
            echo $view->hyperlink(
                $view->translate('Research'), // @translate
                $view->url('admin/automatio-research', [], ['query' => ['item' => $event->getParam('resource')->id()]]),
                ['class' => 'button automatio-research-button']
            );
        }
    }

    public function getConfigForm(PhpRenderer $renderer)
    {
        $access = $this->getServiceLocator()->get(Access::class);
        $form = $this->configForm();
        $form->get('roles')->setValue($access->roles());
        if ($access->keyIsInConfigFile()) {
            $form->remove('key');
        } elseif ($access->key() !== '') {
            $form->get('key')->setAttribute('placeholder', $renderer->translate('A key is saved. Leave this empty to keep it.')); // @translate
        }
        $form->prepare();
        return $renderer->formCollection($form, false);
    }

    public function handleConfigForm(AbstractController $controller)
    {
        $settings = $this->getServiceLocator()->get('Omeka\Settings');
        $form = $this->configForm();
        $form->setData($controller->params()->fromPost());
        if (!$form->isValid()) {
            $controller->messenger()->addFormErrors($form);
            return false;
        }
        $data = $form->getData();
        if (trim((string) ($data['key'] ?? '')) !== '') {
            $settings->set(Access::KEY, trim($data['key']));
        }
        $settings->set(Access::ROLES, array_values((array) ($data['roles'] ?? [])));
        return true;
    }

    private function configForm(): Form
    {
        $form = new Form();
        $form->add([
            'name' => 'key',
            'type' => Password::class,
            'options' => [
                'label' => 'Automatio API key', // @translate
                'info' => 'Make a key at automatio.ai under Integrations, API keys. Switch on agent runs for it and give it a credit limit.', // @translate
            ],
            'attributes' => ['id' => 'automatio-key', 'autocomplete' => 'off'],
        ]);
        $form->add([
            'name' => 'roles',
            'type' => MultiCheckbox::class,
            'options' => [
                'label' => 'Who may use it', // @translate
                'info' => 'Administrators always may. Each question spends credits of your Automatio account.', // @translate
                'value_options' => [
                    Acl::ROLE_EDITOR => 'Editor', // @translate
                    Acl::ROLE_REVIEWER => 'Reviewer', // @translate
                    Acl::ROLE_AUTHOR => 'Author', // @translate
                ],
            ],
        ]);
        $form->getInputFilter()->add(['name' => 'roles', 'required' => false]);
        $form->getInputFilter()->add(['name' => 'key', 'required' => false]);
        return $form;
    }
}

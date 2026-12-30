<?php

namespace AutomatioResearch\Controller\Admin;

use Automatio\Client;
use Automatio\Desk;
use AutomatioResearch\Access;
use Laminas\Http\Response;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\Validator\Csrf;
use Laminas\View\Model\ViewModel;
use Omeka\Api\Exception\NotFoundException;
use Omeka\Api\Exception\PermissionDeniedException;
use Omeka\Api\Representation\ItemRepresentation;

class IndexController extends AbstractActionController
{
    /** What the first question tells about an item. */
    const ABOUT = ['dcterms:creator', 'dcterms:date', 'dcterms:created', 'dcterms:type', 'dcterms:spatial', 'dcterms:identifier'];

    /** @var Access */
    private $access;

    public function __construct(Access $access)
    {
        $this->access = $access;
    }

    /** The page with the panel. With ?item= it asks about that item. */
    public function indexAction()
    {
        $item = $this->item((int) $this->params()->fromQuery('item', 0));
        return new ViewModel([
            'hasKey' => $this->access->key() !== '',
            'isAdmin' => $this->userIsAllowed('Omeka\Controller\Admin\Module', 'configure'),
            'item' => $item,
            'fields' => ['csrf' => $this->csrf()->getHash()],
            'question' => $item ? $this->question($item) : '',
            'mayAdd' => $item === null || $item->userIsAllowed('update'),
        ]);
    }

    /** Answers the panel. The browser asks again every few seconds, no request waits for a task. */
    public function deskAction()
    {
        if (!$this->getRequest()->isPost()) {
            return $this->refuse('Send the form of the research page.', Response::STATUS_CODE_405); // @translate
        }
        if (!$this->csrf()->isValid((string) $this->params()->fromPost('csrf', ''))) {
            return $this->refuse('This page is too old. Load it again.', Response::STATUS_CODE_400); // @translate
        }
        $key = $this->access->key();
        if ($key === '') {
            return $this->refuse('No Automatio API key is set.', Response::STATUS_CODE_200); // @translate
        }

        $itemId = (int) $this->params()->fromQuery('item', 0);
        $desk = new Desk(
            new Client($key, null, 'omeka-s'),
            $key,
            (string) $this->identity()->getId(),
            function (string $title, string $html, string $markdown) use ($itemId): array {
                return $this->save($itemId, $title, $markdown);
            }
        );
        return $this->json($desk->handle($this->params()->fromPost()));
    }

    /** Adds the answer to the item as a private description, or makes a private item from it. */
    private function save(int $itemId, string $title, string $markdown): array
    {
        try {
            if ($itemId) {
                $this->api()->update('items', $itemId, $this->text('dcterms:description', $markdown), [], ['isPartial' => true, 'collectionAction' => 'append']);
                $message = 'Added to the item as a private description.'; // @translate
            } else {
                $data = ['o:is_public' => false] + $this->text('dcterms:title', $title) + $this->text('dcterms:description', $markdown);
                $itemId = $this->api()->create('items', $data)->getContent()->id();
                $message = 'Saved as a private item.'; // @translate
            }
        } catch (PermissionDeniedException $e) {
            return ['url' => '', 'message' => $this->translate('You may not change this item.')]; // @translate
        }
        return [
            'url' => $this->url()->fromRoute('admin/id', ['controller' => 'item', 'id' => $itemId]),
            'message' => $this->translate($message),
        ];
    }

    private function text(string $term, string $text): array
    {
        $property = $this->api()->searchOne('properties', ['term' => $term])->getContent();
        return [$term => [[
            'type' => 'literal',
            'property_id' => $property->id(),
            '@value' => $text,
            'is_public' => $term === 'dcterms:title',
        ]]];
    }

    private function item(int $id): ?ItemRepresentation
    {
        if (!$id) {
            return null;
        }
        try {
            return $this->api()->read('items', $id)->getContent();
        } catch (NotFoundException $e) {
            return null;
        }
    }

    /** Only public values go into the question. The person reads and changes it before it is sent. */
    private function question(ItemRepresentation $item): string
    {
        $lines = [];
        foreach (array_merge(['dcterms:title'], self::ABOUT) as $term) {
            foreach ($item->value($term, ['all' => true]) as $value) {
                if ($value->isPublic() && $value->type() === 'literal') {
                    $lines[] = $this->translate($value->property()->label()) . ': ' . mb_substr(trim((string) $value->value()), 0, 300);
                }
            }
        }
        if ($lines === []) {
            return '';
        }
        return $this->translate('What is known about this work? Look for the people, places, dates and subjects that help to describe it in a catalogue, and for other collections that hold it.') // @translate
            . "\n\n" . implode("\n", $lines);
    }

    private function refuse(string $message, int $status): Response
    {
        return $this->json(['ok' => false, 'again' => false, 'message' => $this->translate($message)], $status);
    }

    private function json(array $data, int $status = Response::STATUS_CODE_200): Response
    {
        $response = $this->getResponse();
        $response->setStatusCode($status);
        $response->getHeaders()->addHeaders(['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store']);
        return $response->setContent(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE));
    }

    private function csrf(): Csrf
    {
        return new Csrf(['name' => 'automatioresearch', 'timeout' => null]);
    }
}

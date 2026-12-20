<?php

namespace Anytech\SecretField;

use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;
use SilverStripe\Security\SecurityToken;

class SecretRevealController extends Controller {
    private static $url_segment = 'secret-reveal';

    private static $allowed_actions = ['reveal'];

    public function httpError($errorCode, $errorMessage = null) {
        parent::httpError(403, 'Forbidden');
    }

    public function index() {
        return $this->httpError(403, 'Forbidden');
    }

    public static function reveal_link(): string {
        return SecurityToken::inst()->addToUrl('/secret-reveal/reveal');
    }

    public function reveal(): HTTPResponse {
        if (!Permission::check('ADMIN')) {
            return $this->jsonResponse(['error' => 'Forbidden'], 403);
        }
        if (!SecurityToken::inst()->checkRequest($this->getRequest())) {
            return $this->jsonResponse(['error' => 'Invalid token'], 400);
        }

        $request = $this->getRequest();
        $class = (string)$request->getVar('class');
        $id = (int)$request->getVar('id');
        $field = (string)$request->getVar('field');

        if (!class_exists($class) || !is_subclass_of($class, DataObject::class) || $id <= 0) {
            return $this->jsonResponse(['error' => 'Unknown record'], 400);
        }
        $record = DataObject::get_by_id($class, $id);
        if (!$record || !$record->canView()) {
            return $this->jsonResponse(['error' => 'Unknown record'], 404);
        }
        if (!$record->getCMSFields()->dataFieldByName($field) instanceof SecretField) {
            return $this->jsonResponse(['error' => 'Unknown field'], 400);
        }

        return $this->jsonResponse(['value' => (string)$record->getField($field)]);
    }

    private function jsonResponse(array $body, int $code = 200): HTTPResponse {
        $response = HTTPResponse::create(json_encode($body), $code);
        $response->addHeader('Content-Type', 'application/json');
        return $response;
    }
}

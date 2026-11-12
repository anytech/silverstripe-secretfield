<?php

namespace Anytech\SecretField;

use SilverStripe\Core\Convert;
use SilverStripe\Forms\TextField;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\View\Requirements;

class SecretField extends TextField {
    protected bool $multiline = false;

    protected bool $showTail = true;

    public function setMultiline(bool $multiline): static {
        $this->multiline = $multiline;
        return $this;
    }

    public function setShowTail(bool $showTail): static {
        $this->showTail = $showTail;
        return $this;
    }

    public function Field($properties = []) {
        Requirements::javascript('anytech/silverstripe-secretfield:client/js/secret-field.js');
        Requirements::css('anytech/silverstripe-secretfield:client/css/secret-field.css');

        $stored = (string)$this->dataValue();
        $hasValue = $stored !== '';
        $hint = 'Enter value';
        if ($hasValue) {
            $hint = $this->showTail
                ? 'Saved (ends ' . substr($stored, -4) . ') - leave blank to keep'
                : 'Saved - leave blank to keep';
        }

        $record = $this->getForm()?->getRecord();
        $revealable = $hasValue && $record instanceof DataObject && $record->isInDB();

        $name = Convert::raw2att($this->getName());
        $id = Convert::raw2att($this->ID());
        $placeholder = Convert::raw2att($hint);
        $disabled = $this->isDisabled() || $this->isReadonly() ? ' disabled' : '';
        $revealAttributes = $revealable
            ? ' data-reveal-url="' . Convert::raw2att(SecretRevealController::reveal_link()) . '"'
                . ' data-record-class="' . Convert::raw2att(get_class($record)) . '"'
                . ' data-record-id="' . (int)$record->ID . '"'
            : '';

        if ($this->multiline) {
            $control = "<textarea name=\"{$name}\" id=\"{$id}\" class=\"text\" rows=\"4\" autocomplete=\"off\""
                . " placeholder=\"{$placeholder}\" data-secret-field data-field=\"{$name}\"{$revealAttributes}{$disabled}></textarea>";
        } else {
            $control = "<input type=\"password\" name=\"{$name}\" id=\"{$id}\" class=\"text\" autocomplete=\"new-password\""
                . " placeholder=\"{$placeholder}\" data-secret-field data-field=\"{$name}\"{$revealAttributes}{$disabled}>";
        }

        $button = $revealable
            ? "<button type=\"button\" class=\"btn btn-outline-secondary secret-field__reveal\" data-target=\"{$id}\">Reveal</button>"
            : '';

        $html = "<div class=\"secret-field\">{$control}{$button}</div>";

        return DBHTMLText::create($this->getName() . '_Field')->setValue($html);
    }

    public function saveInto($record): void {
        if ($this->value === null || $this->value === '') {
            return;
        }
        parent::saveInto($record);
    }
}

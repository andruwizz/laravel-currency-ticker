<?php

namespace App\Entity;

readonly final class RateEntity
{
    public string $id;
    public string $date;
    public float $idr;
    public float $usd;
    public float $aud;
    public float $sgd;

    /**
     * Convert entity into associative array
     * 
     * @return array
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * Create new entity from associative array data
     * 
     * @param array $data
     * 
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $object = new self();
        $object->date = $data['date'];
        $object->idr = $data['idr'];
        $object->usd = $data['usd'];
        $object->aud = $data['aud'];
        $object->sgd = $data['sgd'];
    
        return $object;
    }
}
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
        if (is_array($data['rates'])) {
            $keys = array_keys($data['rates']);
            $rates = [];
            foreach($keys as $key) {
                $rate = [strtolower($key) => $data['rates'][$key]];
                $rates = array_merge($rates, $rate);
            }
            unset($data['rates']);
            $data = array_merge($data, $rates);
        }

        $object = new self();
        $object->date = $data['date'];
        $object->idr = $data['idr'];
        $object->usd = $data['usd'];
        $object->aud = $data['aud'];
        $object->sgd = $data['sgd'];
    
        return $object;
    }
}
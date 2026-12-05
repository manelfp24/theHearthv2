<?php

// modelo para gestionar las ofertas y promociones de la tabla `offers` en la BBDD
class Offer
{
    private $id;
    private $name;
    private $description;
    private $type; // discount, 2x1, combo, code
    private $value;
    private $code;
    private $days_of_week; // días permitidos separados por coma, ej: '1,2' o '3,4,5,6,7'
    private $stackable;    // 1 = acumulable con otras ofertas, 0 = no acumulable
    private $start_date;
    private $end_date;
    private $active;

    // array con los IDs de productos asociados en la tabla `offer_product`
    private $product_ids = [];

    public function __construct() {}

    // GETTERS
    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getDescription() { return $this->description; }
    public function getType() { return $this->type; }
    public function getValue() { return $this->value; }
    public function getCode() { return $this->code; }
    public function getDaysOfWeek() { return $this->days_of_week; }
    public function getStackable() { return $this->stackable; }
    public function getStartDate() { return $this->start_date; }
    public function getEndDate() { return $this->end_date; }
    public function getActive() { return $this->active; }
    public function getProductIds() { return $this->product_ids; }

    // SETTERS
    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setDescription($description) { $this->description = $description; }
    public function setType($type) { $this->type = $type; }
    public function setValue($value) { $this->value = $value; }
    public function setCode($code) { $this->code = $code; }
    public function setDaysOfWeek($days_of_week) { $this->days_of_week = $days_of_week; }
    public function setStackable($stackable) { $this->stackable = $stackable; }
    public function setStartDate($start_date) { $this->start_date = $start_date; }
    public function setEndDate($end_date) { $this->end_date = $end_date; }
    public function setActive($active) { $this->active = $active; }
    public function setProductIds(array $product_ids) { $this->product_ids = $product_ids; }
}
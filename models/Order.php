<?php

// modelo para representar los pedidos de la tabla 
class Order {

    private $id;
    private $user_id;
    private $status; // pending, confirmed, processing, dispatched, delivered, cancelled
    private $order_date;
    private $subtotal;
    private $discount;
    private $total;
    private $payment_method; // cash o card
    private $payment_status; // pending, payed, failed

    // Array con los productos del pedido y sus ingredientes personalizados (added / removed)
    private $items = [];

    public function __construct() {}

    // GETTERS
    public function getId() { return $this->id; }
    public function getUserId() { return $this->user_id; }
    public function getStatus() { return $this->status; }
    public function getOrderDate() { return $this->order_date; }
    public function getSubtotal() { return $this->subtotal; }
    public function getDiscount() { return $this->discount; }
    public function getTotal() { return $this->total; }
    public function getPaymentMethod() { return $this->payment_method; }
    public function getPaymentStatus() { return $this->payment_status; }
    public function getItems() { return $this->items; }

    // SETTERS
    public function setId($id) { $this->id = $id; }
    public function setUserId($user_id) { $this->user_id = $user_id; }
    public function setStatus($status) { $this->status = $status; }
    public function setOrderDate($order_date) { $this->order_date = $order_date; }
    public function setSubtotal($subtotal) { $this->subtotal = $subtotal; }
    public function setDiscount($discount) { $this->discount = $discount; }
    public function setTotal($total) { $this->total = $total; }
    public function setPaymentMethod($payment_method) { $this->payment_method = $payment_method; }
    public function setPaymentStatus($payment_status) { $this->payment_status = $payment_status; }
    public function setItems(array $items) { $this->items = $items; }
}
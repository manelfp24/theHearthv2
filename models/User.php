 <?php

//  Modelo para gestionar usuarios en la BBDD 

class User
{
    // Propiedades privadas acordes a la tabla `users` de thehearth_v2
    private $id;
    private $name;
    private $last_name;
    private $email;
    private $password; // Contraseña codificada con password_hash()
    private $phone;
    private $address;
    private $date_of_birth;
    private $rol; // user o admin
    private $registration_date;

    public function __construct() {}

    // GETTERS
    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getLastName() { return $this->last_name; }
    public function getEmail() { return $this->email; }
    public function getPassword() { return $this->password; }
    public function getPhone() { return $this->phone; }
    public function getAddress() { return $this->address; }
    public function getDateOfBirth() { return $this->date_of_birth; }
    public function getRol() { return $this->rol; }
    public function getRegistrationDate() { return $this->registration_date; }

    // SETTERS
    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setLastName($last_name) { $this->last_name = $last_name; }
    public function setEmail($email) { $this->email = $email; }
    public function setPassword($password) { $this->password = $password; }
    public function setPhone($phone) { $this->phone = $phone; }
    public function setAddress($address) { $this->address = $address; }
    public function setDateOfBirth($date_of_birth) { $this->date_of_birth = $date_of_birth; }
    public function setRol($rol) { $this->rol = $rol; }
    public function setRegistrationDate($registration_date) { $this->registration_date = $registration_date; }
}
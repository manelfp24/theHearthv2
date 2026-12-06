<?php
// DAO para gestionar las consultas de usuarios en la BBDD con MySQLi

class UserDAO
{
    //creamos una variable para luego guardar la conexión con la bbdd en __construct() y no repetir la conexión
    private $db;

    public function __construct()
    {

        $this->db = Database::connect();
    }

    // buscamos un usuario por email (debe ser string) y devuelve un objeto User o null
    public function findByEmail(string $email): ?User
    {
        //hacemos la consulta de los datos de usuario por email
        $sql = "SELECT id, name, last_name, email, password, phone, address, date_of_birth, rol, registration_date
                FROM users
                WHERE email = ?
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        //si prepare() da algun tipo de error devolvemos null
        if (!$stmt) {
            return null;
        }

        //le decimos que el ? que representa el email es un string
        $stmt->bind_param("s", $email);
        $stmt->execute(); //ejecutamos la consulta
        $result = $stmt->get_result(); //obtenemos resultados

        //si devuelve resultado lo guardamos como array asociativo, sino null
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close(); //cerramos

        //si la consulta sql no devuelve ninguna fila ($row), devolvemos null para que el controlador 
        //sepa que no se ha encontrado nada
        if (!$row) {
            return null;
        }

        //si encontramos una fila en la bbdd convertimos el array asociativo en en un objeto User
        //con el metodo buildUser() creado más abajo
        return $this->buildUser($row);
    }

    // buscamos un usuario por id y devuelve un objeto User o null
    public function findById(int $id): ?User
    {

        //hacemos la consulta de los datos de usuario por ID
        $sql = "SELECT id, name, last_name, email, password, phone, address, date_of_birth, rol, registration_date
                FROM users
                WHERE id = ?
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        //si prepare() da algun tipo de error devolvemos null
        if (!$stmt) {
            return null;
        }

        //le decimos que el ? que representa el ID es un int
        $stmt->bind_param("i", $id);
        $stmt->execute(); //ejecutamos la consulta
        $result = $stmt->get_result(); //obtenems resultado

        //si devuelve resultado lo guardamos como array asociativo, sino null
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close(); //cerramos consulta

        //si la consulta sql no devuelve ninguna fila ($row), devolvemos null para que el controlador 
        //sepa que no se ha encontrado nada
        if (!$row) {
            return null;
        }

        //si la consulta devuelve una fila en la bbdd convertimos el array asociativo en en un objeto User
        //con el metodo buildUser() creado más abajo
        return $this->buildUser($row);
    }

    // insertamos un nuevo usuario."bool" indica que esperamos un true o false en base a si ha funcionado o no la funcion
    public function create(User $user): bool
    {
        //añadimos un User a la bbdd
        $sql = "INSERT INTO users (name, last_name, email, password, phone, address, date_of_birth, rol)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        //si prepare() da algun tipo de error devolvemos null
        if (!$stmt) {
            return false;
        }

        $name = $user->getName();
        $lastName = $user->getLastName();
        $email = $user->getEmail();
        $password = $user->getPassword(); // hasheada con password_hash()
        $phone = $user->getPhone();
        $address = $user->getAddress();
        $dateOfBirth = $user->getDateOfBirth();
        $rol = $user->getRol() ?: 'user'; //predeterminado rol "user"

        //paasamos todos los valores como string
        $stmt->bind_param(
            "ssssssss",
            $name,
            $lastName,
            $email,
            $password,
            $phone,
            $address,
            $dateOfBirth,
            $rol
        );

        //ejecutamos, si funciona se guarda un true en $ok
        $ok = $stmt->execute();
        //si funciona...
        if ($ok) {
            //guardamos el ID recien creado
            $user->setId((int) $this->db->insert_id);
        }

        $stmt->close(); //cerramos consulta
        return $ok; //devolvemos true o false si ha funcionado
    }

    // Listamos todos los usuarios en formato array asociativo para el JSON del panel admin.
    // Usamos LEFT JOIN con orders para incluir cuántos pedidos y cuánto ha gastado cada usuario (aunque tenga 0 pedidos)
    public function getAllUsersJson(): array
    {
        $sql = "SELECT u.id, u.name, u.last_name, u.email, u.phone, u.address, u.date_of_birth, u.rol, u.registration_date,
                       COUNT(o.id) AS order_count,
                       COALESCE(SUM(o.total), 0) AS total_spent
                FROM users u
                LEFT JOIN orders o ON u.id = o.user_id
                GROUP BY u.id, u.name, u.last_name, u.email, u.phone, u.address, u.date_of_birth, u.rol, u.registration_date
                ORDER BY u.id ASC";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $users = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $users[] = [
                    'id'                => (int) $row['id'],
                    'name'              => (string) $row['name'],
                    'last_name'         => (string) $row['last_name'],
                    'email'             => (string) $row['email'],
                    'phone'             => (string) ($row['phone'] ?? ''),
                    'address'           => (string) ($row['address'] ?? ''),
                    'date_of_birth'     => (string) ($row['date_of_birth'] ?? ''),
                    'rol'               => (string) $row['rol'],
                    'registration_date' => (string) $row['registration_date'],
                    'order_count'       => (int) $row['order_count'],
                    'total_spent'       => round((float) $row['total_spent'], 2),
                ];
            }
        }

        $stmt->close();
        return $users;
    }

    // cambiamos el rol de un usuario desde el panel de administración
    public function updateRole(int $userId, string $rol): bool
    {
        $sql  = "UPDATE users SET rol = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("si", $rol, $userId);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    // como getAllUsersJson()  pero obteneos un único usuario
    public function getUserByIdJson(int $userId): ?array
    {
        $sql = "SELECT u.id, u.name, u.last_name, u.email, u.phone, u.address, u.date_of_birth, u.rol, u.registration_date,
                       COUNT(o.id) AS order_count,
                       COALESCE(SUM(o.total), 0) AS total_spent
                FROM users u
                LEFT JOIN orders o ON u.id = o.user_id
                WHERE u.id = ?
                GROUP BY u.id, u.name, u.last_name, u.email, u.phone, u.address, u.date_of_birth, u.rol, u.registration_date
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row    = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            return null;
        }

        return [
            'id'                => (int) $row['id'],
            'name'              => (string) $row['name'],
            'last_name'         => (string) $row['last_name'],
            'email'             => (string) $row['email'],
            'phone'             => (string) ($row['phone'] ?? ''),
            'address'           => (string) ($row['address'] ?? ''),
            'date_of_birth'     => (string) ($row['date_of_birth'] ?? ''),
            'rol'               => (string) $row['rol'],
            'registration_date' => (string) $row['registration_date'],
            'order_count'       => (int) $row['order_count'],
            'total_spent'       => round((float) $row['total_spent'], 2),
        ];
    }

    // convertimos la fila asociativa de la BBDD que nos ha devuelto la consulta sql en una instancia de User
    private function buildUser(array $row): User
    {

        //creamos una instancia de User y la rellenamos con los datos del array asociativo $row
        $user = new User();
        $user->setId((int) $row['id']); //nos aseguramos de que el ID se guarde como numero entero con (int $row['id'])
        $user->setName($row['name']);
        $user->setLastName($row['last_name']);
        $user->setEmail($row['email']);
        $user->setPassword($row['password']);
        $user->setPhone($row['phone']);
        $user->setAddress($row['address']);
        $user->setDateOfBirth($row['date_of_birth']);
        $user->setRol($row['rol']);
        $user->setRegistrationDate($row['registration_date']);

        //devolvemos el objeto User
        return $user;
    }

    // funcion prara actualizar los datos del usuario en la bbdd. 
    //si $updatePassword es true, también actualizamos la contraseña
    public function update(User $user, bool $updatePassword = false): bool
    {
        $id          = (int) $user->getId();
        $name        = $user->getName();
        $lastName    = $user->getLastName();
        $email       = $user->getEmail();
        $phone       = $user->getPhone();
        $address     = $user->getAddress();
        $dateOfBirth = $user->getDateOfBirth();

        if ($updatePassword) {
            // consulta SQL incluyendo la nueva contraseña ya hasheada
            $sql = "UPDATE users
                    SET name = ?, last_name = ?, email = ?, password = ?, phone = ?, address = ?, date_of_birth = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            // si prepare() da algún tipo de error devolvemos false
            if (!$stmt) {
                return false;
            }

            $password = $user->getPassword();
            // pasamos los 7 campos como string y el ID final como entero ("i")
            $stmt->bind_param(
                "sssssssi",
                $name,
                $lastName,
                $email,
                $password,
                $phone,
                $address,
                $dateOfBirth,
                $id
            );
        } else {
            // consulta SQL manteniendo intacta la contraseña actual en la bbdd
            $sql = "UPDATE users
                    SET name = ?, last_name = ?, email = ?, phone = ?, address = ?, date_of_birth = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            // si prepare() da algún tipo de error devolvemos false
            if (!$stmt) {
                return false;
            }

            // pasamos los 6 campos como string y el ID final como entero ("i")
            $stmt->bind_param(
                "ssssssi",
                $name,
                $lastName,
                $email,
                $phone,
                $address,
                $dateOfBirth,
                $id
            );
        }

        // ejecutamos la actualización y guardamos true o false en $ok
        $ok = $stmt->execute();
        $stmt->close(); // cerramos la consulta
        return $ok; // devolvemos true o false según si ha funcionado
    }
}

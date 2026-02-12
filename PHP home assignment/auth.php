<?php
class Auth {
  private $user_storage;
  private $user = NULL;

  public function __construct(IStorage $user_storage) {
    $this->user_storage = $user_storage;

    if (isset($_SESSION["user"])) {
      $this->user = $_SESSION["user"];
    }
  }

  public function register($data) {
    if ($this->user_exists($data['email'])) {
      return false; // Email already exists
    }

    $user = [
      'id'          => uniqid(),
      'full_name'   => $data['full_name'],
      'email'       => $data['email'],
      'password'    => password_hash($data['password'], PASSWORD_DEFAULT),
      'admin_status'=> false
    ];
    return $this->user_storage->add($user);
  }

  public function user_exists($email) {
    $users = $this->user_storage->findOne(['email' => $email]);
    return !is_null($users);
  }

  public function authenticate($email, $password) {
    $users = $this->user_storage->findMany(function ($user) use ($email, $password) {
      return $user['email'] === $email && password_verify($password, $user['password']);
    });
    if (count($users) > 0) {
      $this->user = array_shift($users);
      $_SESSION["user"] = $this->user;
      return $this->user;
    }
    return false;
  }

  public function is_authenticated() {
    return !is_null($this->user);
  }

  public function logout() {
    $this->user = NULL;
    unset($_SESSION["user"]);
  }

  public function get_email() {
    return $this->user['email'];
  }

  public function is_admin() {
    return $this->is_authenticated() && $this->user['admin_status'];
  }

  public function login($user) {
    $this->user = $user;
    $_SESSION["user"] = $user;
  }

  public function authenticated_user() {
    return $this->user;
  }
}
?>
<?php
include_once("storage.php");

class CarStorage extends Storage {
  public function __construct() {
    parent::__construct(new JsonIO('cars.json'));
  }

  public function add($cars): string {
    $id = $cars['id'];
    $this->contents[] = $cars;
    return $id;
  }

  public function delete(string $id) {
    unset($this->contents[$id]);
  }

  public function update(string $id, $cars) {
    $this->contents[$id] = $cars;
  }
}
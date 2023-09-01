<?php

namespace pocketmine\level\generator\hell\math;

use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ListTag;

class BoundingBox {

  public $x0;
  public $y0;
  public $z0;
  public $x1;
  public $y1;
  public $z1;

  public function __construct1($array) {
    if (count($array) == 6) {
      $this->x0 = $array[0];
      $this->y0 = $array[1];
      $this->z0 = $array[2];
      $this->x1 = $array[3];
      $this->y1 = $array[4];
      $this->z1 = $array[5];
    }
  }

  public function __construct2(BoundingBox $boundingBox) {
    $this->x0 = $boundingBox->x0;
    $this->y0 = $boundingBox->y0;
    $this->z0 = $boundingBox->z0;
    $this->x1 = $boundingBox->x1;
    $this->y1 = $boundingBox->y1;
    $this->z1 = $boundingBox->z1;
  }

  public function __construct3($x0, $y0, $z0, $x1, $y1, $z1) {
    $this->x0 = $x0;
    $this->y0 = $y0;
    $this->z0 = $z0;
    $this->x1 = $x1;
    $this->y1 = $y1;
    $this->z1 = $z1;
  }

  public function __construct4(Vector3 $vec0, Vector3 $vec1) {
    $this->x0 = min($vec0->getX(), $vec1->getX());
    $this->y0 = min($vec0->getY(), $vec1->getY());
    $this->z0 = min($vec0->getZ(), $vec1->getZ());
    $this->x1 = max($vec0->getX(), $vec1->getX());
    $this->y1 = max($vec0->getY(), $vec1->getY());
    $this->z1 = max($vec0->getZ(), $vec1->getZ());
  }

  public function __construct5($x0, $z0, $x1, $z1) {
    $this->x0 = $x0;
    $this->z0 = $z0;
    $this->x1 = $x1;
    $this->z1 = $z1;
    $this->y0 = 1;
    $this->y1 = 512;
  }

  public static function getUnknownBox() {
    return new BoundingBox(PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MIN, PHP_INT_MIN, PHP_INT_MIN);
  }

  public static function orientBox($x, $y, $z, $xOffset, $yOffset, $zOffset, $xLength, $yLength, $zLength, int $orientation) {
    switch ($orientation) {
      case Vector3::SIDE_NORTH:
        return new BoundingBox($x + $xOffset, $y + $yOffset, $z - $zLength + 1 + $zOffset, $x + $xLength - 1 + $xOffset, $y + $yLength - 1 + $yOffset, $z + $zOffset);
      case Vector3::SIDE_WEST:
        return new BoundingBox($x - $zLength + 1 + $zOffset, $y + $yOffset, $z + $xOffset, $x + $zOffset, $y + $yLength - 1 + $yOffset, $z + $xLength - 1 + $xOffset);
      case Vector3::SIDE_EAST:
        return new BoundingBox($x + $zOffset, $y + $yOffset, $z + $xOffset, $x + $zLength - 1 + $zOffset, $y + $yLength - 1 + $yOffset, $z + $xLength - 1 + $xOffset);
      case Vector3::SIDE_SOUTH:
      default:
        return new BoundingBox($x + $xOffset, $y + $yOffset, $z + $zOffset, $x + $xLength - 1 + $xOffset, $y + $yLength - 1 + $yOffset, $z + $zLength - 1 + $zOffset);
    }
  }

  public static function createProper($x0, $y0, $z0, $x1, $y1, $z1) {
    return new BoundingBox(min($x0, $x1), min($y0, $y1), min($z0, $z1), max($x0, $x1), max($y0, $y1), max($z0, $z1));
  }

  public function intersects(BoundingBox $boundingBox) {
    return $this->x1 >= $boundingBox->x0 && $this->x0 <= $boundingBox->x1 && $this->z1 >= $boundingBox->z0 && $this->z0 <= $boundingBox->z1 && $this->y1 >= $boundingBox->y0 && $this->y0 <= $boundingBox->y1;
  }

  public function intersects2($x0, $z0, $x1, $z1) {
    return $this->x1 >= $x0 && $this->x0 <= $x1 && $this->z1 >= $z0 && $this->z0 <= $z1;
  }

  public function expand(BoundingBox $boundingBox) {
    $this->x0 = min($this->x0, $boundingBox->x0);
    $this->y0 = min($this->y0, $boundingBox->y0);
    $this->z0 = min($this->z0, $boundingBox->z0);
    $this->x1 = max($this->x1, $boundingBox->x1);
    $this->y1 = max($this->y1, $boundingBox->y1);
    $this->z1 = max($this->z1, $boundingBox->z1);
  }

  public function move($x, $y, $z) {
    $this->x0 += $x;
    $this->y0 += $y;
    $this->z0 += $z;
    $this->x1 += $x;
    $this->y1 += $y;
    $this->z1 += $z;
  }

  public function moved($x, $y, $z) {
      return new BoundingBox($this->x0 + $x, $this->y0 + $y, $this->z0 + $z, $this->x1 + $x, $this->y1 + $y, $this->z1 + $z);
  }

  public function isInside(Vector3 $vec): bool {
    return $vec->getX() >= $this->x0 && $vec->getX() <= $this->x1 && $vec->getZ() >= $this->z0 && $vec->getZ() <= $this->z1 && $vec->getY() >= $this->y0 && $vec->getY() <= $this->y1;
  }

  public function getLength(): Vector3 {
      return new Vector3($this->x1 - $this->x0, $this->y1 - $this->y0, $this->z1 - $this->z0);
  }

  public function getXSpan(): int {
      return $this->x1 - $this->x0 + 1;
  }

  public function getYSpan(): int {
      return $this->y1 - $this->y0 + 1;
  }

  public function getZSpan(): int {
      return $this->z1 - $this->z0 + 1;
  }

  public function createTag(): ListTag {
      return new ListTag("", [$this->x0, $this->y0, $this->z0, $this->x1, $this->y1, $this->z1]);
  }

  public function __toString(): string {
      return sprintf("BoundingBox(x0=%d, y0=%d, z0=%d, x1=%d, y1=%d, z1=%d)", $this->x0, $this->y0, $this->z0, $this->x1, $this->y1, $this->z1);
  }
}

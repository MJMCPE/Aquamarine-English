<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

namespace pocketmine\math;

use pocketmine\utils\Random;
use function abs;
use function ceil;
use function floor;
use function max;
use function round;
use function sqrt;
use const PHP_ROUND_HALF_UP;

class Vector3{

	public const int SIDE_DOWN = 0;
	public const int SIDE_UP = 1;
	public const int SIDE_NORTH = 2;
	public const int SIDE_SOUTH = 3;
	public const int SIDE_WEST = 4;
	public const int SIDE_EAST = 5;

	public float $x;
	public float $y;
	public float $z;

	public function __construct(float $x = 0, float $y = 0, float $z = 0){
		$this->x = $x;
		$this->y = $y;
		$this->z = $z;
	}

	public function getX(): float{
		return $this->x;
	}

	public function getY(): float{
		return $this->y;
	}

	public function getZ(): float{
		return $this->z;
	}

	public function getFloorX(): int{
		return (int) floor($this->x);
	}

	public function getFloorY(): int{
		return (int) floor($this->y);
	}

	public function getFloorZ(): int{
		return (int) floor($this->z);
	}

	public function getRight(): float{
		return $this->x;
	}

	public function getUp(): float{
		return $this->y;
	}

	public function getForward(): float{
		return $this->z;
	}

	public function getSouth(): float{
		return $this->x;
	}

	public function getWest(): float{
		return $this->z;
	}

	public function add(Vector3|float $x, float $y = 0, float $z = 0): Vector3{
		if($x instanceof Vector3){
			return new Vector3($this->x + $x->x, $this->y + $x->y, $this->z + $x->z);
		}else{
			return new Vector3($this->x + $x, $this->y + $y, $this->z + $z);
		}
	}

	public function subtract(Vector3|float $x, float $y = 0, float $z = 0): Vector3{
		if($x instanceof Vector3){
			return $this->add(-$x->x, -$x->y, -$x->z);
		}else{
			return $this->add(-$x, -$y, -$z);
		}
	}

	public function multiply(float $number): Vector3{
		return new Vector3($this->x * $number, $this->y * $number, $this->z * $number);
	}

	public function divide(float $number): Vector3{
		return new Vector3($this->x / $number, $this->y / $number, $this->z / $number);
	}

	public function ceil(): Vector3{
		return new Vector3((int) ceil($this->x), (int) ceil($this->y), (int) ceil($this->z));
	}

	public function floor(): Vector3{
		return new Vector3((int) floor($this->x), (int) floor($this->y), (int) floor($this->z));
	}

	public function round(int $precision = 0, int $mode = PHP_ROUND_HALF_UP): Vector3{
		return $precision > 0 ?
			new Vector3(round($this->x, $precision, $mode), round($this->y, $precision, $mode), round($this->z, $precision, $mode)) :
			new Vector3((int) round($this->x, $precision, $mode), (int) round($this->y, $precision, $mode), (int) round($this->z, $precision, $mode));
	}

	public function abs(): Vector3{
		return new Vector3(abs($this->x), abs($this->y), abs($this->z));
	}

	public function getSide(int $side, int $step = 1): Vector3{
		switch((int) $side){
			case Vector3::SIDE_DOWN:
				return new Vector3($this->x, $this->y - $step, $this->z);
			case Vector3::SIDE_UP:
				return new Vector3($this->x, $this->y + $step, $this->z);
			case Vector3::SIDE_NORTH:
				return new Vector3($this->x, $this->y, $this->z - $step);
			case Vector3::SIDE_SOUTH:
				return new Vector3($this->x, $this->y, $this->z + $step);
			case Vector3::SIDE_WEST:
				return new Vector3($this->x - $step, $this->y, $this->z);
			case Vector3::SIDE_EAST:
				return new Vector3($this->x + $step, $this->y, $this->z);
			default:
				return $this;
		}
	}

	public function down(int $step = 1): Vector3{
		return $this->getSide(self::SIDE_DOWN, $step);
	}

	public function up(int $step = 1){
		return $this->getSide(self::SIDE_UP, $step);
	}

	public function north(int $step = 1): Vector3{
		return $this->getSide(self::SIDE_NORTH, $step);
	}

	public function south(int $step = 1): Vector3{
		return $this->getSide(self::SIDE_SOUTH, $step);
	}

	public function west(int $step = 1): Vector3{
		return $this->getSide(self::SIDE_WEST, $step);
	}

	public function east(int $step = 1): Vector3{
		return $this->getSide(self::SIDE_EAST, $step);
	}

	public function asVector3() : Vector3{
		return new Vector3($this->x, $this->y, $this->z);
	}

	public static function getOppositeSide(int $side): int{
 		switch((int) $side){
 			case Vector3::SIDE_DOWN:
 				return Vector3::SIDE_UP;
 			case Vector3::SIDE_UP:
 				return Vector3::SIDE_DOWN;
 			case Vector3::SIDE_NORTH:
 				return Vector3::SIDE_SOUTH;
 			case Vector3::SIDE_SOUTH:
 				return Vector3::SIDE_NORTH;
 			case Vector3::SIDE_WEST:
 				return Vector3::SIDE_EAST;
 			case Vector3::SIDE_EAST:
 				return Vector3::SIDE_WEST;
 			default:
 				return -1;
		}
 	}

	public function distance(Vector3 $pos): float{
		return sqrt($this->distanceSquared($pos));
	}

	public function distanceSquared(Vector3 $pos): float{
		return (($this->x - $pos->x) ** 2) + (($this->y - $pos->y) ** 2) + (($this->z - $pos->z) ** 2);
	}

	public function maxPlainDistance($x, $z = 0): float{
		if($x instanceof Vector3){
			return $this->maxPlainDistance($x->x, $x->z);
		}elseif($x instanceof Vector2){
			return $this->maxPlainDistance($x->x, $x->y);
		}else{
			return max(abs($this->x - $x), abs($this->z - $z));
		}
	}

	public function length(): float{
		return sqrt($this->lengthSquared());
	}

	public function lengthSquared(): float{
		return $this->x * $this->x + $this->y * $this->y + $this->z * $this->z;
	}

	public function normalize(): Vector3{
		$len = $this->lengthSquared();
		if($len > 0){
			return $this->divide(sqrt($len));
		}

		return new Vector3(0, 0, 0);
	}

	public function dot(Vector3 $v) : float{
		return $this->x * $v->x + $this->y * $v->y + $this->z * $v->z;
	}

	public function cross(Vector3 $v): Vector3{
		return new Vector3(
			$this->y * $v->z - $this->z * $v->y,
			$this->z * $v->x - $this->x * $v->z,
			$this->x * $v->y - $this->y * $v->x
		);
	}

	public function equals(Vector3 $v){
		return $this->x == $v->x and $this->y == $v->y and $this->z == $v->z;
	}

	/**
	 * Returns a new vector with x val: boolue equal to the second parameter, along the line between this vector and the
	 * passed in vector, or null if not possible.
	 */
	public function getIntermediateWithXValue(Vector3 $v, float $x): ?Vector3{
		$xDiff = $v->x - $this->x;

		if(($xDiff * $xDiff) < 0.0000001){
			return null;
		}

		$f = ($x - $this->x) / $xDiff;

		if($f < 0 or $f > 1){
			return null;
		}else{
			return new Vector3($x, $this->y + ($v->y - $this->y) * $f, $this->z + ($v->z - $this->z) * $f);
		}
	}

	/**
	 * Returns a new vector with y value equal to the second parameter, along the line between this vector and the
	 * passed in vector, or null if not possible.
	 */
	public function getIntermediateWithYValue(Vector3 $v, float $y): ?Vector3{
		$yDiff = $v->y - $this->y;

		if(($yDiff * $yDiff) < 0.0000001){
			return null;
		}

		$f = ($y - $this->y) / $yDiff;

		if($f < 0 or $f > 1){
			return null;
		}else{
			return new Vector3($this->x + ($v->x - $this->x) * $f, $y, $this->z + ($v->z - $this->z) * $f);
		}
	}

	/**
	 * Returns a new vector with z value equal to the second parameter, along the line between this vector and the
	 * passed in vector, or null if not possible.
	 */
	public function getIntermediateWithZValue(Vector3 $v, float $z): ?Vector3{
		$zDiff = $v->z - $this->z;

		if(($zDiff * $zDiff) < 0.0000001){
			return null;
		}

		$f = ($z - $this->z) / $zDiff;

		if($f < 0 or $f > 1){
			return null;
		}else{
			return new Vector3($this->x + ($v->x - $this->x) * $f, $this->y + ($v->y - $this->y) * $f, $z);
		}
	}

	public function setComponents(float $x, float $y, float $z): static{
		$this->x = $x;
		$this->y = $y;
		$this->z = $z;
		return $this;
	}

	public function fromObjectAdd(Vector3 $pos, float $x, float $y, float $z): static{
		$this->x = $pos->x + $x;
		$this->y = $pos->y + $y;
		$this->z = $pos->z + $z;
		return $this;
	}

	public function __toString(): string{
		return "Vector3(x=" . $this->x . ",y=" . $this->y . ",z=" . $this->z . ")";
	}

	public static function createRandomDirection(Random $random): Vector3{
		return VectorMath::getDirection3D($random->nextFloat() * 2 * pi(), $random->nextFloat() * 2 * pi());
	}
}

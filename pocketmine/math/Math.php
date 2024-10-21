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

/**
 * Math related classes, like matrices, bounding boxes and vector
 */

namespace pocketmine\math;

use function sqrt;
use function max;
use function min;

abstract class Math{

	/**
	 * @param float $n
	 */
	public static function floorFloat($n) : int{
		$i = (int) $n;
		return $n >= $i ? $i : $i - 1;
	}

	/**
	 * @param float $n
	 */
	public static function ceilFloat($n) : int{
		$i = (int) $n;
		return $n <= $i ? $i : $i + 1;
	}

	/**
	 * @param $value
	 * @param $low
	 * @param $high
	 *
	 * @return mixed
	 */
	public static function clamp($value, $low, $high){
		return min($high, max($low, $value));
	}

	/**
	 * Solves a quadratic equation with the given coefficients and returns an array of up to two solutions.
	 *
	 * @return float[]
	 */
	public static function solveQuadratic(float $a, float $b, float $c) : array{
		if($a === 0.0){
			throw new \InvalidArgumentException("Coefficient a cannot be 0!");
		}
		$discriminant = $b ** 2 - 4 * $a * $c;
		if($discriminant > 0){ //2 real roots
			$sqrtDiscriminant = sqrt($discriminant);
			return [
				(-$b + $sqrtDiscriminant) / (2 * $a),
				(-$b - $sqrtDiscriminant) / (2 * $a)
			];
		}elseif($discriminant == 0){ //1 real root
			return [
				-$b / (2 * $a)
			];
		}else{ //No real roots
			return [];
		}
	}

	private function __construct(){
		//NOOP
	}

    /**
     * @param int|float $num
     *
     * @return int
     */
    public static function signum($num) : int{
        if($num == 0){
            return 0;
        }
        return $num > 0 ? 1 : -1;
    }

    /**
     * Returns the next pseudorandom, Gaussian ("normally") distributed double
     * value with mean 0.0 and standard deviation 1.0.
     *
     * @return float
     */
    public static function randomGaussian() : float{
        return sqrt(-2 * log(lcg_value())) * cos(2 * M_PI * lcg_value());
    }
}

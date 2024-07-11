<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\level\generator\ender\noise;

class NoiseGeneratorOctaves
{

    /**
     * Collection of noise generation functions.  Output is combined to produce different octaves of noise.
     */

    /** @var NoiseGeneratorImproved[] */
    private $generatorCollection;

    /** @var int */
    private $octaves;

    public int $sizeX;
    public int $sizeY;
    public int $sizeZ;

    public int $xScale;
    public int $yScale;
    public int $zScale;


    public function __construct($seed, int $octavesIn, int $sizeX, int $sizeY, int $sizeZ)
    {
        $this->octaves = $octavesIn;
        $this->generatorCollection = new \SplFixedArray($octavesIn);
        $this->sizeX = $sizeX;
        $this->sizeY = $sizeY;
        $this->sizeZ = $sizeZ;

        for ($i = 0; $i < $octavesIn; ++$i) {
            $this->generatorCollection[$i] = new NoiseGeneratorImproved($seed);
        }
    }

    public function setXScale(float $scale){
      $this->xScale = $scale;
    }
    public function setYScale(float $scale){
      $this->yScale = $scale;
    }
    public function setZScale(float $scale){
      $this->zScale = $scale;
    }


    /*
     * pars:(par2,3,4=noiseOffset ; so that adjacent noise segments connect) (pars5,6,7=x,y,zArraySize),(pars8,10,12 =
     * x,y,z noiseScale)
     */

    public function generateNoiseOctaves8(array &$noiseArray, int $xOffset, int $zOffset, int $xSize, int $zSize, float $xScale, float $zScale, float $p_76305_10_)
    {
        return $this->generateNoiseOctaves($noiseArray, $xOffset, 10, $zOffset, $xSize, 1, $zSize, $xScale, 1.0, $zScale);
    }

    public function generateNoiseOctaves(array $noiseArray, int $x, int $y, int $z, $lacunarity, $persistence)
    {
      if ($noiseArray === null) {
          $noiseArray = [];
      } else {
          for ($i = 0; $i < count($noiseArray); ++$i) {
              $noiseArray[$i] = 0.0;
          }
      }

      $freq = 1;
      $amp = 1;

      $x *= $this->xScale;
      $y *= $this->yScale;
      $z *= $this->zScale;

        for ($j = 0; $j < $this->octaves; ++$j) {

          $dx = $x * $freq;
          $dz = $z * $freq;
          // compute integer part
          $lx = floor($dx);
          $lz = floor($dz);
          // compute fractional part
          $dx -= $lx;
          $dz -= $lz;
          // wrap integer part to 0..16777216
          $lx %= 16777216;
          $lz %= 16777216;
          // add to fractional part
          $dx += $lx;
          $dz += $lz;

          $dy = $y * $freq;

          $this->generatorCollection[$j]->populateNoiseArray($noiseArray, $dx, $dy, $dz, $this->sizeX, $this->sizeY, $this->sizeZ, $this->xScale * $freq, $this->yScale * $freq, $this->zScale * $freq, $amp);

          $freq *= $lacunarity;
          $amp *= $persistence;
        }


        return $noiseArray;
    }

}

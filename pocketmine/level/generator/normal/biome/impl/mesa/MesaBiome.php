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

namespace pocketmine\level\generator\normal\biome\impl\mesa;

use pocketmine\level\generator\normal\biome\type\CoveredBiome;
use pocketmine\level\generator\normal\math\CustomRandom;
use pocketmine\level\generator\normal\noise\SimplexF;
use pocketmine\level\generator\normal\populator\CactusPopulator;
use pocketmine\level\generator\normal\populator\DeadBushPopulator;
use pocketmine\block\Block;
use pocketmine\utils\Random;

class MesaBiome extends CoveredBiome
{

    public $randY = 0;
    public $redSandThreshold = 0;
    public $isRedSand = false;
    public $currMeta = 0;
    public $startY = 0;
    protected $colorLayer = [];
    protected $redSandNoise;
    protected $colorNoise;
    protected $moundNoise;
    //cache this too so we can access it in getSurfaceBlock and getSurfaceMeta without needing to calculate it twice
    protected $moundHeight;

    public function __construct()
    {
        $cactus = new CactusPopulator();
        $cactus->setBaseAmount(1);
        $cactus->setRandomAmount(1);
        $this->addPopulator($cactus);

        $deadBush = new DeadBushPopulator();
        $deadBush->setBaseAmount(3);
        $deadBush->setRandomAmount(2);
        $this->addPopulator($deadBush);

        $this->colorLayer = [];
        $this->redSandNoise = new SimplexF(new CustomRandom(937478913), 2, 1 / 4, 1 / 4.0);
        $this->colorNoise = new SimplexF(new CustomRandom(193759875), 2, 1 / 4, 1 / 32.0);
        $this->moundNoise = new SimplexF(new CustomRandom(347228794), 2, 1 / 4, $this->getMoundFrequency());

        $random = new CustomRandom(29864);

        for ($i = 0; $i < 64; $i++) {
            $this->colorLayer[$i] = -1;
        }
        $this->setRandomLayerColor($random, 14, 1); // orange
        $this->setRandomLayerColor($random, 8, 4); // yellow
        $this->setRandomLayerColor($random, 7, 12); // brown
        $this->setRandomLayerColor($random, 10, 14); // red
        for ($i = 0, $j = 0; $i < $random->nextBoundedInt(3) + 3; $i++) {
            $j += $random->nextBoundedInt(6) + 4;
            if ($j >= count($this->colorLayer) - 3) {
                break;
            }
            if ($random->nextBoundedInt(2) === 0 || $j < count($this->colorLayer) - 1 && $random->nextBoundedInt(2) === 0) {
                $this->colorLayer[$j - 1] = 8; // light gray
            } else {
                $this->colorLayer[$j] = 0; // white
            }
        }

        $this->setMoundHeight(17);
        $this->setBaseHeight(2.0);
        $this->setHeightVariation(0.025);
    }

    protected function getMoundFrequency(): float
    {
        return 1 / 128.0;
    }

    private function setRandomLayerColor(Random $random, int $sliceCount, int $color): void
    {
        for ($i = 0; $i < $random->nextBoundedInt(4) + $sliceCount; $i++) {
            $j = $random->nextBoundedInt(count($this->colorLayer));
            $k = 0;
            while ($k < $random->nextBoundedInt(2) + 1 && $j < count($this->colorLayer)) {
                $this->colorLayer[$j++] = $color;
                $k++;
            }
        }
    }

    public function setMoundHeight(int $height): void
    {
        $this->moundHeight = $height;
    }

    public function getSurfaceDepth(int $y): int
    {
        $this->isRedSand = $y < $this->redSandThreshold;
        $this->startY = $y;
        //if true, we'll be generating red sand
        return $this->isRedSand ? 3 : $y - 66;
    }

    public function getSurfaceBlock(int $y): int
    {
        if ($this->isRedSand) {
            return 12; // Hardcode
        } else {
            $this->currMeta = $this->colorLayer[($y + $this->randY) & 0x3F];
            return $this->currMeta === -1 ? 172 : 159;
        }
    }

    public function getSurfaceMeta(int $y): int
    {
        if ($this->isRedSand) {
            return 1; // Hardcode
        } else {
            return max(0, $this->currMeta);
        }
    }

    public function getGroundDepth(int $y): int
    {
        return $this->isRedSand ? 2 : 0;
    }

    public function getGroundBlock(int $y): int
    {
        return Block::RED_SANDSTONE;
    }

    public function getName(): string
    {
        return "Mesa";
    }

    public function preCover(int $x, int $z)
    {
        $this->randY = round(($this->colorNoise->noise2D($x, $z, true) + 1) * 1.5);
        $this->redSandThreshold = 71 + round(($this->redSandNoise->noise2D($x, $z, true) + 1) * 1.5);
    }

    public function getHeightOffset(int $x, int $z): int
    {
        $n = $this->moundNoise->noise2D($x, $z, true);
        $a = self::minHill();
        return ($n > $a && $n < $a + 0.2) ? (int)(($n - $a) * 5 * $this->moundHeight) : ($n < $a + 0.1 ? 0 : $this->moundHeight);
    }

    protected function minHill(): float
    {
        return -0.1;
    }
}

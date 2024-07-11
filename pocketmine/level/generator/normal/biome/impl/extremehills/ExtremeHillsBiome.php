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

namespace pocketmine\level\generator\normal\biome\impl\extremehills;

use pocketmine\level\generator\normal\biome\type\SnowyBiome;
use pocketmine\level\generator\normal\math\CustomRandom;
use pocketmine\level\generator\normal\populator\TreePopulator;
use pocketmine\block\Block;
use pocketmine\level\generator\noise\Simplex;
use pocketmine\level\generator\object\OreType;
use pocketmine\level\generator\populator\Ore;

class ExtremeHillsBiome extends SnowyBiome{

  private Simplex $snowNoise;
  private int $x = 0;
  private int $z = 0;

    public function __construct(bool $tree = true)
    {
        parent::__construct();

        $ores = new Ore();
    		$ores->setOreTypes([
    				new OreType(Block::get(Block::EMERALD_ORE, 5), 1, 8, 0, 16)
    		]);
        $this->addPopulator($ores);

        if ($tree) {
            $trees = new TreePopulator(\pocketmine\block\Wood::SPRUCE);
            $trees->setBaseAmount(2);
            $trees->setRandomAmount(2);
            $this->addPopulator($trees);
        }

        $this->setBaseHeight(1);
        $this->setHeightVariation(0.5);

        $this->snowNoise = new Simplex(new CustomRandom(1337), 8, 100.0 / 8.0, 1.0 / 9000);
    }

    public function getCoverBlock(int $y): int
    {
        $this->x++;
        $this->z++;
        if($y > 92){
          if($y > 102) return parent::getCoverBlock($y);
          $v = $this->snowNoise->noise2D($this->x, $this->z, true);
          if($this->snowNoise->noise2D($this->x, $this->z) > 0){
            return parent::getCoverBlock($y);
          }
        }
        return Block::AIR;
    }

    public function getName(): string
    {
        return "Extreme Hills";
    }

    public function doesOverhang(): bool
    {
        return true;
    }

}

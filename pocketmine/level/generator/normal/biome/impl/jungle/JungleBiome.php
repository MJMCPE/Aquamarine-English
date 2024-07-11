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

namespace pocketmine\level\generator\normal\biome\impl\jungle;

use pocketmine\level\generator\normal\biome\type\GrassyBiome;
use pocketmine\level\generator\normal\populator\MelonPopulator;
use pocketmine\level\generator\normal\populator\tree\BigJungleTreePopulator;
use pocketmine\level\generator\normal\populator\tree\JungleTreePopulator;
use pocketmine\level\generator\normal\populator\tree\JungleFloorPopulator;

class JungleBiome extends GrassyBiome
{

    public function __construct()
    {
        parent::__construct();

        $bigTrees = new BigJungleTreePopulator();
        $bigTrees->setBaseAmount(20);
        $bigTrees->setRandomAmount(60);
        $this->addPopulator($bigTrees);

        $trees = new JungleTreePopulator();
        $trees->setBaseAmount(10);
        $this->addPopulator($trees);

        $melon = new MelonPopulator();
        $melon->setBaseAmount(-40);
        $melon->setRandomAmount(70);
        $this->addPopulator($melon);

        $floor = new JungleFloorPopulator();
        $floor->setBaseAmount(20);
        $floor->setRandomAmount(10);
        $this->addPopulator($floor);
    }

    public function getName(): string
    {
        return "Jungle";
    }
}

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

class JungleBiome extends GrassyBiome
{

    public function __construct()
    {
        parent::__construct();

        $trees = new JungleTreePopulator();
        $trees->setBaseAmount(10);
        $this->addPopulator($trees);

        $bigTrees = new BigJungleTreePopulator();
        $bigTrees->setBaseAmount(6);
        $this->addPopulator($bigTrees);

        $melon = new MelonPopulator();
        $melon->setBaseAmount(-65);
        $melon->setRandomAmount(70);
        $this->addPopulator($melon);
    }

    public function getName(): string
    {
        return "Jungle";
    }
}

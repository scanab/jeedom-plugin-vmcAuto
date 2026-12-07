<?php
/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/

/* * ***************************Includes********************************* */
require_once __DIR__  . '/../../../../core/php/core.inc.php';

class vmcAuto extends eqLogic {
  public static function computeAirDensity($temperature, $pression) {
    if (!is_numeric($temperature) || !is_finite((float)$temperature) || !is_numeric($pression) || !is_finite((float)$pression))
	  throw new Exception(__(__METHOD__ . "($temperature, $pression) : Erreur de données", __FILE__));
    $AVOGADRO = 6.02214179*pow(10, 23);      // Avogadro constant, mol-1 (NIST, CODATA 2006)
    $BOLTZMANN = 1.3806504*pow(10, -23);     // Boltzmann constant, J K-1 (NIST, CODATA 2006)
    $UNIVERSAL_GAZ = $AVOGADRO * $BOLTZMANN; // universal gas constant J mol-1 K-1
    if ($temperature <= -273.15) {
      throw new Exception(__('La température doit être supérieure à 0° Kelvin', __FILE__));
    }
    if ($pression <= 0) {
      throw new Exception(__('La pression atmosphérique doit être supérieure à zéro', __FILE__));
    }
    return $pression * 100.0 / $UNIVERSAL_GAZ / ($temperature + 273.15);
  }
  
  // H2O saturation pressure from Lowe & Ficke, 1974
  public static function computeH2oSaturationPressure($temperature) {
    if (!is_numeric($temperature) || !is_finite((float)$temperature))
	  throw new Exception(__(__METHOD__ . "($temperature) : Erreur de données", __FILE__));
    if ($temperature < -50) {
      throw new Exception(__('Le calcul de la pression de saturation en-dessous de -50° C n\'est pas possible', __FILE__));
    }
    $pwat = 6.107799961 + $temperature*(0.4436518521 + $temperature*(0.01428945805 + $temperature*(2.650648471*pow(10, -4) + $temperature*(3.031240396*pow(10, -6) + $temperature*(2.034080948*pow(10, -8) + $temperature*6.136820929*pow(10, -11))))));
    $pice = 6.109177956 + $temperature*(0.5034698970 + $temperature*(0.01886013408 + $temperature*(4.176223716*pow(10, -4) + $temperature*(5.824720280*pow(10, -6) + $temperature*(4.838803174*pow(10, -8) + $temperature*1.838826904*pow(10, -11))))));
    $saturationPressure = min($pwat, $pice);
    if (!is_finite($saturationPressure) || $saturationPressure <= 0) {
      throw new Exception(__('La formule fournit une pression de saturation invalide pour cette température', __FILE__));
    }
    return $saturationPressure;
  }
  
  // calcul de la concentration d'eau en g/m3 en fonction de la température, de la pression et du taux d'humidité
  public static function computeH2oConcentration($temperature, $pression, $humidity) {
    log::add('vmcAuto', 'debug', "computeH2oConcentration($temperature, $pression, $humidity)");
    if (!is_numeric($temperature) || !is_finite((float)$temperature) || !is_numeric($pression) || !is_finite((float)$pression) || !is_numeric($humidity) || !is_finite((float)$humidity))
	  throw new Exception(__(__METHOD__ . "($temperature, $pression, $humidity) : Erreur de données", __FILE__));
    $MH2O = 18.01534; // molar mass of water, g mol-1
    if (($humidity < 0) || ($humidity > 100)) {
      throw new Exception(__('Cette humidité relative est impossible', __FILE__));
    }
    if ($temperature < -50.0) {
      throw new Exception(__('Le calcul de la pression de saturation en-dessous de -50° C n\'est pas possible', __FILE__));
    }
    $airDensity = self::computeAirDensity($temperature, $pression);
    $psat = self::computeH2oSaturationPressure($temperature);
    $ph2o = $psat * $humidity / 100;
    if (($ph2o > $psat) || ($ph2o > $pression)) {
      throw new Exception(__('La concentration est plus haute que la saturation', __FILE__), 1001);
    }
    $vmr = $ph2o / $pression;
    return $vmr * $MH2O * $airDensity;
  }

  // calcul du taux d'humidité fonction de la température, de la pression et de la concentration en h2o
  public static function computeH2oHumidity($temperature, $pression, $h2oConcentration) {
    log::add('vmcAuto', 'debug', "computeH2oHumidity($temperature, $pression, $h2oConcentration)");
    if (!is_numeric($temperature) || !is_finite((float)$temperature) || !is_numeric($pression) || !is_finite((float)$pression) || !is_numeric($h2oConcentration) || !is_finite((float)$h2oConcentration))
	  throw new Exception(__(__METHOD__ . "($temperature, $pression, $h2oConcentration) : Erreur de données", __FILE__));
    $MH2O = 18.01534; // molar mass of water, g mol-1
    if ($h2oConcentration < 0) {
      throw new Exception(__('Une concentration négative n\'est pas possible', __FILE__));
    }
    if ($temperature < -50.0) {
      throw new Exception(__('Le calcul de la pression de saturation en-dessous de -50° C n\'est pas possible', __FILE__));
    }
    $airDensity = self::computeAirDensity($temperature, $pression);
    //log::add('vmcAuto', 'debug', "airDensity = $airDensity");
    $psat = self::computeH2oSaturationPressure($temperature);
    //log::add('vmcAuto', 'debug', "psat = $psat");
    $vmr = $h2oConcentration / $MH2O / $airDensity;
    //log::add('vmcAuto', 'debug', "vmr = $vmr");
    $ph2o = $vmr * $pression;
    //log::add('vmcAuto', 'debug', "ph2o = $ph2o");
    if (($ph2o > $psat) || ($ph2o > $pression)) {
      throw new Exception(__('La concentration est plus haute que la saturation', __FILE__), 1001);
    }
    return $ph2o / $psat * 100;
  }

  public static function computeTheoreticalH2oHumidity($exteriorTemperature, $exteriorHumidity, $interiorTemperature) {
    if (!is_numeric($exteriorTemperature) || !is_finite((float)$exteriorTemperature) || !is_numeric($exteriorHumidity) || !is_finite((float)$exteriorHumidity) || !is_numeric($interiorTemperature) || !is_finite((float)$interiorTemperature))
      throw new Exception(__(__METHOD__ . "($exteriorTemperature, $exteriorHumidity, $interiorTemperature) : Erreur de données", __FILE__));
    if ($exteriorHumidity < 0 || $exteriorHumidity > 100) {
      throw new Exception(__('Cette humidité relative est impossible', __FILE__));
    }

    $exteriorVaporPressure = self::computeH2oSaturationPressure($exteriorTemperature) * $exteriorHumidity / 100;
    $interiorSaturationPressure = self::computeH2oSaturationPressure($interiorTemperature);
    return min(100.0, $exteriorVaporPressure / $interiorSaturationPressure * 100);
  }

  /*     * *************************Attributs****************************** */

  /*
  * Permet de définir les possibilités de personnalisation du widget (en cas d'utilisation de la fonction 'toHtml' par exemple)
  * Tableau multidimensionnel - exemple: array('custom' => true, 'custom::layout' => false)
  public static $_widgetPossibility = array();
  */

  /*
  * Permet de crypter/décrypter automatiquement des champs de configuration du plugin
  * Exemple : "param1" & "param2" seront cryptés mais pas "param3"
  public static $_encryptConfigKey = array('param1', 'param2');
  */

  /*     * ***********************Methode static*************************** */

  /*
  * Fonction exécutée automatiquement toutes les minutes par Jeedom
  */
  public static function cron() {
    foreach (eqLogic::byType('vmcAuto', true) as $eqLogic) {
      $autorefresh = $eqLogic->getConfiguration('autorefresh');
      if ($eqLogic->getIsEnable() == 1 && $autorefresh != '') {
        try {
          $c = new Cron\CronExpression(checkAndFixCron($autorefresh), new Cron\FieldFactory);
          if ($c->isDue()) {
            $eqLogic->calculate();
          }
        } catch (Exception $exc) {
          log::add('vmcAuto', 'error', __('Expression cron non valide pour', __FILE__) . ' ' . $eqLogic->getHumanName() . ' : ' . $autorefresh);
        }
      }
    }
  }

  /*
  * Fonction exécutée automatiquement toutes les 5 minutes par Jeedom
  public static function cron5() {}
  */

  /*
  * Fonction exécutée automatiquement toutes les 10 minutes par Jeedom
  public static function cron10() {}
  */

  /*
  * Fonction exécutée automatiquement toutes les 15 minutes par Jeedom
  public static function cron15() {}
  */

  /*
  * Fonction exécutée automatiquement toutes les 30 minutes par Jeedom
  public static function cron30() {}
  */

  /*
  * Fonction exécutée automatiquement toutes les heures par Jeedom
  public static function cronHourly() {}
  */

  /*
  * Fonction exécutée automatiquement tous les jours par Jeedom
  public static function cronDaily() {}
  */

  /*     * *********************Méthodes d'instance************************* */

  // Fonction exécutée automatiquement avant la création de l'équipement
  public function preInsert() {
  }

  // Fonction exécutée automatiquement après la création de l'équipement
  public function postInsert() {
  }

  // Fonction exécutée automatiquement avant la mise à jour de l'équipement
  public function preUpdate() {
    $this->validateMandatoryCmdInConfig('cmdPressionAtmo', 'info', 'pression atmosphérique');
    $this->validateMandatoryCmdInConfig('cmdTemperatureExt', 'info', 'température extérieure');
    $this->validateMandatoryCmdInConfig('cmdTemperatureInt', 'info', 'température interieure');
    $this->validateMandatoryCmdInConfig('cmdHumidityExt', 'info', 'humidité extérieure');
    $this->validateMandatoryCmdInConfig('cmdHumidityInt', 'info', 'humidité interieure');
    $this->validateMandatoryCmdInConfig('cmdVmcOn', 'action', 'ON de la ventilation');
    $this->validateOptionalCmdInConfig('cmdVmcState', 'info', 'état de la ventilation');
    if ($this->getConfiguration('typeVmc') == 'cmdOnOff') 
      $this->validateMandatoryCmdInConfig('cmdVmcOff', 'action', 'OFF de la ventilation');
  }

  private function validateOptionalCmdInConfig($confEntry, $type, $label) {
    $conf = $this->getConfiguration($confEntry);
    if ($conf != '') {
      $cmdId = trim(str_replace('#', '', $conf));
      $cmd = cmd::byId($cmdId);
      if (!is_object($cmd)) throw new Exception(__("La commmande $label doit être une commande valide", __FILE__));
      if ($cmd->getType() != $type) throw new Exception(__("La commmande $label doit être de type $type", __FILE__));
    }
  }
  
  private function validateMandatoryCmdInConfig($confEntry, $type, $label) {
    $conf = $this->getConfiguration($confEntry);
    if ($conf != '') {
      $cmdId = trim(str_replace('#', '', $conf));
      $cmd = cmd::byId($cmdId);
      if (!is_object($cmd)) throw new Exception(__("La commmande $label doit être une commande valide", __FILE__));
      if ($cmd->getType() != $type) throw new Exception(__("La commmande $label doit être de type $type", __FILE__));
    } else {
      if (!is_object($cmd)) throw new Exception(__("La commmande $label doit être renseignée", __FILE__));
    }
  }


  // Fonction exécutée automatiquement après la mise à jour de l'équipement
  public function postUpdate() {
  }

  // Fonction exécutée automatiquement avant la sauvegarde (création ou mise à jour) de l'équipement
  public function preSave() {
    if ($this->getConfiguration('autorefresh') == '') {
      $this->setConfiguration('autorefresh', '* * * * *');
    }
    if ($this->getConfiguration('maxSensorAge') == '') {
      $this->setConfiguration('maxSensorAge', 30);
    }
    $this->getHygrometrySettings();
    $this->getMaxSensorAgeSeconds();
  }

  // Fonction exécutée automatiquement après la sauvegarde (création ou mise à jour) de l'équipement
  public function postSave() {
    $cmd = $this->getCmd(null, 'refresh');
    if (!is_object($cmd)) {
      $cmd = new vmcAutoCmd();
      $cmd->setLogicalId('refresh');
      $cmd->setName(__('Rafraichir', __FILE__));
      $cmd->setIsVisible(1);
      $cmd->setOrder(0);
	}
    $cmd->setType('action');
    $cmd->setSubType('other');
    $cmd->setEqLogic_id($this->getId());
    $cmd->save();

    $cmd = $this->getCmd(null, 'H2OconcentrationInt');
    if (!is_object($cmd)) {
      $cmd = new vmcAutoCmd();
      $cmd->setLogicalId('H2OconcentrationInt');
      $cmd->setName(__('Concentration H2O intérieur', __FILE__));
      $cmd->setIsVisible(1);
	  $cmd->setUnite('g/m3');
	  $cmd->setConfiguration('historizeRound', 3);
      $cmd->setTemplate('dashboard', 'core::line');
      $cmd->setTemplate('mobile', 'core::line');
      $cmd->setOrder(5);
	}
    $cmd->setType('info');
    $cmd->setSubType('numeric');
    $cmd->setEqLogic_id($this->getId());
    $cmd->save();

    $cmd = $this->getCmd(null, 'H2OconcentrationExt');
    if (!is_object($cmd)) {
      $cmd = new vmcAutoCmd();
      $cmd->setLogicalId('H2OconcentrationExt');
      $cmd->setName(__('Concentration H2O extérieur', __FILE__));
      $cmd->setIsVisible(1);
	  $cmd->setUnite('g/m3');
	  $cmd->setConfiguration('historizeRound', 3);
      $cmd->setTemplate('dashboard', 'core::line');
      $cmd->setTemplate('mobile', 'core::line');
      $cmd->setOrder(4);
	}
    $cmd->setType('info');
    $cmd->setSubType('numeric');
    $cmd->setEqLogic_id($this->getId());
    $cmd->save();

    $cmd = $this->getCmd(null, 'theoreticalH2OhumidityInt');
    if (!is_object($cmd)) {
      $cmd = new vmcAutoCmd();
      $cmd->setLogicalId('theoreticalH2OhumidityInt');
      $cmd->setName(__('Humidité intérieure théorique accessible', __FILE__));
      $cmd->setIsVisible(1);
	  $cmd->setUnite('%');
	  $cmd->setConfiguration('historizeRound', 3);
      $cmd->setTemplate('dashboard', 'core::line');
      $cmd->setTemplate('mobile', 'core::line');
      $cmd->setOrder(6);
	}
    $cmd->setConfiguration('minValue', '0');
    $cmd->setConfiguration('maxValue', '100');
    $cmd->setType('info');
    $cmd->setSubType('numeric');
    $cmd->setEqLogic_id($this->getId());
    $cmd->save();
	
    $cmd = $this->getCmd(null, 'regulationState');
    if (!is_object($cmd)) {
      $cmd = new vmcAutoCmd();
      $cmd->setLogicalId('regulationState');
      $cmd->setName(__('Régulation en cours', __FILE__));
      $cmd->setIsVisible(1);
      $cmd->setTemplate('dashboard', 'core::line');
      $cmd->setTemplate('mobile', 'core::line');
      $cmd->setOrder(7);
	}
    $cmd->setType('info');
    $cmd->setSubType('binary');
    $cmd->setEqLogic_id($this->getId());
    $cmd->save();

    $this->getAutomationOwnershipCmd();
	
    $cmd = $this->getCmd(null, 'autoState');
    if (!is_object($cmd)) {
      $cmd = new vmcAutoCmd();
      $cmd->setLogicalId('autoState');
      $cmd->setName(__('Etat automatisme', __FILE__));
      $cmd->setIsVisible(0);
      $cmd->setTemplate('dashboard', 'core::line');
      $cmd->setTemplate('mobile', 'core::line');
      $cmd->setOrder(3);
	}
    $cmd->setType('info');
    $cmd->setSubType('binary');
    $cmd->setEqLogic_id($this->getId());
    $cmd->save();
	
    $cmd = $this->getCmd(null, 'autoOn');
    if (!is_object($cmd)) {
      $cmd = new vmcAutoCmd();
      $cmd->setLogicalId('autoOn');
      $cmd->setName(__('Activer automatisme', __FILE__));
      $cmd->setIsVisible(1);
      $cmd->setTemplate('dashboard', 'core::binarySwitch');
      $cmd->setTemplate('mobile', 'core::binarySwitch');
      $cmd->setOrder(1);
	}
    $cmd->setType('action');
    $cmd->setSubType('other');
    $cmd->setEqLogic_id($this->getId());
    $cmd->setConfiguration('infoValue', '1');
    $cmd->setConfiguration('infoName', 'autoState');
    $cmd->setValue($this->getCmd('info', 'autoState')->getId());
    $cmd->save();
    	
    $cmd = $this->getCmd(null, 'autoOff');
    if (!is_object($cmd)) {
      $cmd = new vmcAutoCmd();
      $cmd->setLogicalId('autoOff');
      $cmd->setName(__('Désactiver automatisme', __FILE__));
      $cmd->setIsVisible(1);
      $cmd->setTemplate('dashboard', 'core::binarySwitch');
      $cmd->setTemplate('mobile', 'core::binarySwitch');
      $cmd->setOrder(2);
	}
    $cmd->setType('action');
    $cmd->setSubType('other');
    $cmd->setEqLogic_id($this->getId());
    $cmd->setConfiguration('infoValue', '0');
    $cmd->setConfiguration('infoName', 'autoState');
    $cmd->setValue($this->getCmd('info', 'autoState')->getId());
    $cmd->save();
  }

  // Fonction exécutée automatiquement avant la suppression de l'équipement
  public function preRemove() {
  }

  // Fonction exécutée automatiquement après la suppression de l'équipement
  public function postRemove() {
  }

  /*
  * Permet de crypter/décrypter automatiquement des champs de configuration des équipements
  * Exemple avec le champ "Mot de passe" (password)
  public function decrypt() {
    $this->setConfiguration('password', utils::decrypt($this->getConfiguration('password')));
  }
  public function encrypt() {
    $this->setConfiguration('password', utils::encrypt($this->getConfiguration('password')));
  }
  */

  /*
  * Permet de modifier l'affichage du widget (également utilisable par les commandes)
  public function toHtml($_version = 'dashboard') {}
  */

  /*
  * Permet de déclencher une action avant modification d'une variable de configuration du plugin
  * Exemple avec la variable "param3"
  public static function preConfig_param3( $value ) {
    // do some checks or modify on $value
    return $value;
  }
  */

  /*
  * Permet de déclencher une action après modification d'une variable de configuration du plugin
  * Exemple avec la variable "param3"
  public static function postConfig_param3($value) {
    // no return value
  }
  */

  public function calculate() {
    try {
      log::add('vmcAuto', 'debug', "Traitement de l'equipement : " . $this->getHumanName() . " (" . $this->getId() . ")");

      $hygrometrySettings = $this->getHygrometrySettings();
      $maxSensorAgeSeconds = $this->getMaxSensorAgeSeconds();
      $pressure = $this->getFreshSensorValue('cmdPressionAtmo', 'pression atmosphérique', $maxSensorAgeSeconds);
      $exteriorTemperature = $this->getFreshSensorValue('cmdTemperatureExt', 'température extérieure', $maxSensorAgeSeconds);
      $exteriorHumidity = $this->getFreshSensorValue('cmdHumidityExt', 'humidité extérieure', $maxSensorAgeSeconds);
      $interiorTemperature = $this->getFreshSensorValue('cmdTemperatureInt', 'température intérieure', $maxSensorAgeSeconds);
      $interiorHumidity = $this->getFreshSensorValue('cmdHumidityInt', 'humidité intérieure', $maxSensorAgeSeconds);

      if ($pressure <= 0) {
        throw new Exception(__('La pression atmosphérique doit être supérieure à zéro', __FILE__));
      }
      if ($exteriorTemperature < -50 || $interiorTemperature < -50) {
        throw new Exception(__('Une température est sous la limite de calcul de -50 °C', __FILE__));
      }
      if ($exteriorHumidity < 0 || $exteriorHumidity > 100 || $interiorHumidity < 0 || $interiorHumidity > 100) {
        throw new Exception(__('Un taux d’humidité doit être compris entre 0 et 100 %', __FILE__));
      }

      $cExt = self::computeH2oConcentration($exteriorTemperature, $pressure, $exteriorHumidity);
      $cInt = self::computeH2oConcentration($interiorTemperature, $pressure, $interiorHumidity);

      $theoreticalH2OhumidityInt = self::computeTheoreticalH2oHumidity(
        $exteriorTemperature,
        $exteriorHumidity,
        $interiorTemperature
      );
    } catch (Exception $exc) {
      log::add('vmcAuto', 'error', 'Entrée invalide ou périmée : ' . $exc->getMessage());
      $this->handleInvalidCalculationInput();
      return;
    }

    try {
      $cmdConcentrationExt = $this->getCmd(null, 'H2OconcentrationExt');
      $cmdConcentrationExt->event($cExt);
      log::add('vmcAuto', 'debug', "concentration H2O extérieur : $cExt g/m3");
      $cmdConcentrationInt = $this->getCmd(null, 'H2OconcentrationInt');
      $cmdConcentrationInt->event($cInt);
      log::add('vmcAuto', 'debug', "concentration H2O intérieur : $cInt g/m3");
      $cmdTheoreticalH2OhumidityInt = $this->getCmd(null, 'theoreticalH2OhumidityInt');
      $cmdTheoreticalH2OhumidityInt->event($theoreticalH2OhumidityInt);
      log::add('vmcAuto', 'debug', "concentration H2O intérieur théorique accessible : $theoreticalH2OhumidityInt %");

      $maxHumidity = $hygrometrySettings['maxHygrometry'];
      $minHumidity = $hygrometrySettings['minHygrometry'];
      $seuilDeclenchement = $hygrometrySettings['seuilDeclenchement'];
      $humidityInt = $interiorHumidity;
      if ($this->isAutomatismeOn()) {
        log::add('vmcAuto', 'debug', "Automatisme is ON");
        $cmdRegulationState = $this->getCmd(null, 'regulationState');
        log::add('vmcAuto', 'debug', "humidityInt : $humidityInt / theoreticalH2OhumidityInt : $theoreticalH2OhumidityInt / maxHumidity : $maxHumidity / minHumidity : $minHumidity");
        $ventilationRequired = false;
        if ($humidityInt > $maxHumidity && $theoreticalH2OhumidityInt <= ($humidityInt - $seuilDeclenchement)) {
          log::add('vmcAuto', 'debug', '$humidityInt > $maxHumidity && $theoreticalH2OhumidityInt <= ($humidityInt - $seuilDeclenchement)');
          log::add('vmcAuto', 'debug', "$humidityInt > $maxHumidity && $theoreticalH2OhumidityInt <= " . ($humidityInt - $seuilDeclenchement));
          $ventilationRequired = true;
        } else if ($humidityInt < $minHumidity && $theoreticalH2OhumidityInt >= ($humidityInt + $seuilDeclenchement)) {
          log::add('vmcAuto', 'debug', '$humidityInt < $minHumidity && $theoreticalH2OhumidityInt >= ($humidityInt + $seuilDeclenchement)');
          log::add('vmcAuto', 'debug', "$humidityInt < $minHumidity && $theoreticalH2OhumidityInt >= " . ($humidityInt + $seuilDeclenchement));
          $ventilationRequired = true;
        }

        if ($ventilationRequired) {
          if ($this->startVentilation()) {
            $this->setRegulationActive(true);
          }
          $cmdRegulationState->event($this->isRegulationActive() ? 1 : 0);
        } else {
          if ($this->isRegulationActive()) {
            $this->releaseVentilationControl();
          }
          $cmdRegulationState->event($this->isRegulationActive() ? 1 : 0);
        }
      } else {
        log::add('vmcAuto', 'debug', "Automatisme is OFF");
        $cmdRegulationState = $this->getCmd(null, 'regulationState');
        if ($this->isRegulationActive()) {
          $this->releaseVentilationControl();
        }
        $cmdRegulationState->event($this->isRegulationActive() ? 1 : 0);
      }
    } catch (Exception $exc) {
      log::add('vmcAuto', 'error', $exc->getMessage());
    }    
  }

  private function getMaxSensorAgeSeconds() {
    $maxSensorAge = $this->getConfiguration('maxSensorAge', 30);
    if (!is_numeric($maxSensorAge) || !is_finite((float)$maxSensorAge) || (int)$maxSensorAge < 1 || (float)$maxSensorAge != (int)$maxSensorAge) {
      throw new Exception(__('L’âge maximal des mesures doit être un nombre entier de minutes supérieur à zéro', __FILE__));
    }
    return (int)$maxSensorAge * 60;
  }

  private function getFreshSensorValue($configurationKey, $label, $maxAgeSeconds) {
    $cmdId = trim(str_replace('#', '', $this->getConfiguration($configurationKey)));
    if ($cmdId == '') {
      throw new Exception(__('Commande non configurée : ', __FILE__) . $label);
    }
    $cmd = cmd::byId($cmdId);
    if (!is_object($cmd)) {
      throw new Exception(__('Commande introuvable : ', __FILE__) . $label . ' (#' . $cmdId . ')');
    }
    if ($cmd->getType() != 'info') {
      throw new Exception(__('La commande configurée pour ', __FILE__) . $label . ' doit être de type info');
    }

    $value = $cmd->execCmd();
    if (!is_numeric($value) || !is_finite((float)$value)) {
      throw new Exception(__('Valeur non numérique ou absente pour : ', __FILE__) . $label);
    }

    $collectDate = $cmd->getCollectDate();
    $collectedAt = is_string($collectDate) && $collectDate != '' ? strtotime($collectDate) : false;
    if ($collectedAt === false) {
      throw new Exception(__('Date de collecte invalide pour : ', __FILE__) . $label);
    }
    $ageSeconds = time() - $collectedAt;
    if ($ageSeconds < 0) {
      throw new Exception(__('Date de collecte dans le futur pour : ', __FILE__) . $label);
    }
    if ($ageSeconds > $maxAgeSeconds) {
      throw new Exception(__('Mesure périmée pour : ', __FILE__) . $label . ' (' . $ageSeconds . ' s)');
    }
    return (float)$value;
  }

  private function getHygrometrySettings() {
    $minHumidity = $this->getNumericConfiguration('minHygrometry', 40, 0, 100, 'humidité minimale');
    $maxHumidity = $this->getNumericConfiguration('maxHygrometry', 70, 0, 100, 'humidité maximale');
    if ($minHumidity >= $maxHumidity) {
      throw new Exception(__('L’humidité minimale doit être inférieure à l’humidité maximale', __FILE__));
    }
    return array(
      'minHygrometry' => $minHumidity,
      'maxHygrometry' => $maxHumidity,
      'seuilDeclenchement' => $this->getNumericConfiguration('seuilDeclenchement', 5, 0, 100, 'seuil de déclenchement')
    );
  }

  private function getNumericConfiguration($key, $default, $minimum, $maximum, $label) {
    $value = $this->getConfiguration($key, $default);
    if (!is_numeric($value) || !is_finite((float)$value) || $value < $minimum || $value > $maximum) {
      throw new Exception(__('La configuration ', __FILE__) . $label . __(' doit être un nombre compris entre ', __FILE__) . $minimum . ' et ' . $maximum);
    }
    return (float)$value;
  }

  private function handleInvalidCalculationInput() {
    if ($this->isRegulationActive()) {
      log::add('vmcAuto', 'warning', 'Libération du boost demandée car une entrée de calcul est invalide ou périmée.');
      try {
        $this->releaseVentilationControl();
      } catch (Exception $exc) {
        log::add('vmcAuto', 'error', 'Impossible de libérer le pilotage de la ventilation : ' . $exc->getMessage());
      }
    }
    $cmdRegulationState = $this->getCmd(null, 'regulationState');
    $cmdRegulationState->event($this->isRegulationActive() ? 1 : 0);
  }

  public function isRegulationActive() {
    $cmd = $this->getAutomationOwnershipCmd();
    return $this->getValueFromCmd($cmd->getId()) == 1;
  }

  private function setRegulationActive($active) {
    $cmd = $this->getAutomationOwnershipCmd();
    $cmd->event($active ? 1 : 0);
  }

  private function getAutomationOwnershipCmd() {
    $cmd = $this->getCmd(null, 'ventilationStartedByAutomation');
    if (!is_object($cmd)) {
      $cmd = new vmcAutoCmd();
      $cmd->setLogicalId('ventilationStartedByAutomation');
      $cmd->setName(__('Ventilation démarrée par l’automatisme', __FILE__));
      $cmd->setIsVisible(0);
      $cmd->setOrder(8);
      $cmd->setType('info');
      $cmd->setSubType('binary');
      $cmd->setEqLogic_id($this->getId());
      $cmd->save();
      $cmd->event(0);
    }
    return $cmd;
  }

  public function releaseVentilationControl() {
    if (!$this->isRegulationActive()) {
      return false;
    }
    if ($this->getConfiguration('typeVmc') == 'cmdOnOff' && !$this->stopVentilation()) {
      return false;
    }
    $this->setRegulationActive(false);
    return true;
  }

  public function isAutomatismeOn() {
    $cmdAutoState = $this->getCmd(null, 'autoState');
    log::add('vmcAuto', 'debug', __METHOD__ . "() / cmdId=$cmdId");
    return $this->getValueFromCmd($cmdAutoState->getId());
  }

  public function isVmcOn() {
    $cmdId = trim(str_replace('#', '', $this->getConfiguration('cmdVmcState')));
    log::add('vmcAuto', 'debug', __METHOD__ . "() / cmdId=$cmdId");
    return $this->getValueFromCmd($cmdId);
  }
  
  private function getValueFromCmd($cmdId) {
    if ($cmdId == '') {
	  log::add('vmcAuto', 'error', "cmdId indéfini");
	  return null;
	}
    $cmd = cmd::byId($cmdId);
    if (!is_object($cmd)) {
	  log::add('vmcAuto', 'error', "cmd #" . $cmdId . "# introuvable");
	  return null;
	}
    return $cmd->execCmd();
  }

  public function startVentilation() {
    $cmdId = trim(str_replace('#', '', $this->getConfiguration('cmdVmcOn')));
    if ($cmdId == '') {
      log::add('vmcAuto', 'error', 'Commande ON de la ventilation non configurée');
      return false;
    }
    $cmd = cmd::byId($cmdId);
    if (!is_object($cmd)) {
      log::add('vmcAuto', 'error', "Commande ON de la ventilation introuvable : $cmdId");
      return false;
    }
    if ($this->getConfiguration('typeVmc') == 'timer') {
      if (!$this->isVmcOn()) {
        log::add('vmcAuto', 'info', "Start ventilation");
      } else {
        log::add('vmcAuto', 'debug', "Relance du timer de la ventilation");
	  }
      $cmd->execCmd();
      return true;
    } else if ($this->getConfiguration('typeVmc') == 'cmdOnOff') {
      if (!$this->isVmcOn()) {
        log::add('vmcAuto', 'info', "Start ventilation");
        $cmd->execCmd();
        return true;
      } else {
        log::add('vmcAuto', 'debug', "Ventilation déja allumée");
      }
    } else {
        log::add('vmcAuto', 'error', "Type de VMC inconnue : " . $this->getConfiguration('typeVmc'));
	}
    return false;
  }

  public function stopVentilation() {
    $typeVmc = $this->getConfiguration('typeVmc');
    if ($typeVmc != 'cmdOnOff') return false;
    $cmdId = trim(str_replace('#', '', $this->getConfiguration('cmdVmcOff')));
    if ($cmdId == '') {
      log::add('vmcAuto', 'error', 'Commande OFF de la ventilation non configurée');
      return false;
    }
    $cmd = cmd::byId($cmdId);
    if (!is_object($cmd)) {
      log::add('vmcAuto', 'error', "Commande OFF de la ventilation introuvable : $cmdId");
      return false;
    }
    log::add('vmcAuto', 'info', "Stop ventilation");
    $cmd->execCmd();
    return true;
  }

  /*     * **********************Getteur Setteur*************************** */

}

class vmcAutoCmd extends cmd {
  /*     * *************************Attributs****************************** */

  /*
  public static $_widgetPossibility = array();
  */

  /*     * ***********************Methode static*************************** */


  /*     * *********************Methode d'instance************************* */

  /*
  * Permet d'empêcher la suppression des commandes même si elles ne sont pas dans la nouvelle configuration de l'équipement envoyé en JS
  public function dontRemoveCmd() {
    return true;
  }
  */

  // Exécution d'une commande
  public function execute($_options = array()) {
    log::add('vmcAuto', 'debug', "Execute " . $this->getLogicalId() . ' on ' . $this->getEqLogic()->getHumanName());
    switch ($this->getLogicalId()) {
      case 'vmcON' :
        $eqlogic = $this->getEqLogic();
        $eqlogic->startVentilation();
        break;
      case 'vmcOFF' :
        $eqlogic = $this->getEqLogic();
        $eqlogic->stopVentilation();
        break;
      case 'refresh' :
        $eqlogic = $this->getEqLogic();
        $eqlogic->calculate();
        break;
      case 'autoOn' :
      case 'autoOff' :
        $eqlogic = $this->getEqLogic();
        $infoName = $this->getConfiguration('infoName');
        $infoValue = $this->getConfiguration('infoValue') == 1 ? 1 : 0;
        $infoCmd = $eqlogic->getCmd(null, $infoName);
        $infoCmd->event($infoValue);
        if ($this->getLogicalId() == 'autoOff') $eqlogic->releaseVentilationControl();
        break;
      //case 'vmcState' :
      case 'H2OconcentrationInt' :
      case 'H2OconcentrationExt' :
      case 'theoreticalH2OhumidityInt' :
      case 'autoState' :
        break;
    }
  }

  /*     * **********************Getteur Setteur*************************** */

}

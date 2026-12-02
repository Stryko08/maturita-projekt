<?php
session_start();

$trvanieSekundy = 30 * 60; // 30 minút

// Spustenie alebo reštart testu
if ($_SERVER["REQUEST_METHOD"] === "POST" && (isset($_POST["spustit_test"]) || isset($_POST["novy_test"]))) {
    $cesta = __DIR__ . "/otazky.json";
    $vybrane = [];

    if (file_exists($cesta)) {
        $data = json_decode(file_get_contents($cesta), true);
        if (is_array($data) && count($data) > 0) {
            shuffle($data);
            $vybrane = array_slice($data, 0, 40);
        }
    }

    $_SESSION["test_otazky"] = $vybrane;
    $_SESSION["index_otazky"] = 0;
    $_SESSION["odpovede"] = [];
    $_SESSION["hotovo"] = false;
    $_SESSION["cas_konca"] = time() + $trvanieSekundy;

    header("Location: testy.php");
    exit;
}

$otazky = $_SESSION["test_otazky"] ?? [];
$index = (int)($_SESSION["index_otazky"] ?? 0);
$odpovede = $_SESSION["odpovede"] ?? [];
$hotovo = (bool)($_SESSION["hotovo"] ?? false);
$casKonca = (int)($_SESSION["cas_konca"] ?? (time() + $trvanieSekundy));
$pocetOtazok = count($otazky);

// Kontrola uplynutia 30-minútového limitu
if ($pocetOtazok > 0 && !$hotovo && time() >= $casKonca) {
    $hotovo = true;
    $_SESSION["hotovo"] = true;
}

// Spracovanie odpovede, navigácie alebo ukončenia testu
if ($_SERVER["REQUEST_METHOD"] === "POST" && $pocetOtazok > 0 && !$hotovo) {
    $aktualnaOtazka = $otazky[$index] ?? null;
    $idAktualnej = (string)($aktualnaOtazka["id"] ?? ($index + 1));

    if (isset($_POST["volba"])) {
        $odpovede[$idAktualnej] = (string)$_POST["volba"];
        $_SESSION["odpovede"] = $odpovede;
    }

    if (isset($_POST["skoc_na_otazku"])) {
        $ciel = (int)$_POST["skoc_na_otazku"];
        if ($ciel >= 0 && $ciel < $pocetOtazok) {
            $index = $ciel;
            $_SESSION["index_otazky"] = $index;
        }
    } elseif (isset($_POST["dalsia_otazka"]) && $index < $pocetOtazok - 1) {
        $index++;
        $_SESSION["index_otazky"] = $index;
    } elseif (isset($_POST["predchadzajuca_otazka"]) && $index > 0) {
        $index--;
        $_SESSION["index_otazky"] = $index;
    } elseif (isset($_POST["vyhodnotit_test"]) || isset($_POST["ukoncit_test"])) {
        $hotovo = true;
        $_SESSION["hotovo"] = true;
    }

    header("Location: testy.php");
    exit;
}

$zostavajuceSekundy = max(0, $casKonca - time());

// Výpočet správnych odpovedí
$spravneCount = 0;
if ($hotovo && $pocetOtazok > 0) {
    foreach ($otazky as $i => $o) {
        $id = (string)($o["id"] ?? ($i + 1));
        $spravna = strtoupper(trim((string)($o["spravna"] ?? "")));
        $uzivatel = strtoupper(trim((string)($odpovede[$id] ?? "")));
        if ($uzivatel !== "" && $uzivatel === $spravna) {
            $spravneCount++;
        }
    }
}

$aktualna = $otazky[$index] ?? null;
$idAkt = $aktualna ? (string)($aktualna["id"] ?? ($index + 1)) : "";
$ulozenePreAkt = $odpovede[$idAkt] ?? "";
?>
<!DOCTYPE html>
<html lang="sk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Testy – Skupina B | DriveTest</title>
  <link rel="stylesheet" href="style.css?v=3">
</head>
<body>

  <header class="horna-modra-lista">
    <div class="lista-nazov">Testy – Skupina B</div>
    <?php if ($pocetOtazok > 0 && !$hotovo): ?>
      <div class="casovac-box" id="casovac">30:00</div>
    <?php endif; ?>
  </header>

  <main class="test-obal">
    <?php if ($pocetOtazok === 0): ?>
      <div id="test-uvod" class="test-uvod">
        <h2>Skúšobný test – Skupina B</h2>
        <p>Na vyplnenie testu máte 30 minút. Odpovede ukladajte postupne tlačidlami pod otázkou.</p>
        <form method="post" action="testy.php">
          <button id="spustit-test-btn" class="btn" type="submit" name="spustit_test" value="1">
            Spustiť test skupiny B
          </button>
        </form>
      </div>

    <?php elseif ($hotovo): ?>
      <div id="vysledok-testu">
        <h2>Výsledok testu</h2>
        <p class="vysledok-skore">
          Správne odpovede: <strong><?php echo $spravneCount; ?> / <?php echo $pocetOtazok; ?></strong>
        </p>
        <form method="post" action="testy.php">
          <button type="submit" name="novy_test" value="1" class="btn">
            Spustiť nový test
          </button>
        </form>
      </div>

    <?php else: ?>
      <!-- Riadok čísel otázok 1 2 3 4 5... pod modrou lištou -->
      <form method="post" action="testy.php" class="cisla-otazok-riadok">
        <?php for ($i = 0; $i < $pocetOtazok; $i++): ?>
          <?php
            $idPor = (string)($otazky[$i]["id"] ?? ($i + 1));
            $jeZodpovedana = isset($odpovede[$idPor]) && $odpovede[$idPor] !== "";
            $triedaCisla = "cislo-btn";
            if ($i === $index) {
                $triedaCisla .= " aktivna";
            } elseif ($jeZodpovedana) {
                $triedaCisla .= " zodpovedana";
            }
          ?>
          <button type="submit" name="skoc_na_otazku" value="<?php echo $i; ?>" class="<?php echo $triedaCisla; ?>">
            <?php echo ($i + 1); ?>
          </button>
        <?php endfor; ?>
      </form>

      <div id="aktivny-test">
        <div class="oznacenie-otazky">Otázka <?php echo ($index + 1); ?> z <?php echo $pocetOtazok; ?></div>

        <form method="post" action="testy.php" id="form-otazka">
          <p class="text-otazky"><?php echo htmlspecialchars($aktualna["otazka"] ?? ""); ?></p>

          <div class="zoznam-moznosti">
            <?php foreach (($aktualna["moznosti"] ?? []) as $kluc => $text): ?>
              <?php $klucStr = (string)$kluc; ?>
              <label class="moznost-obdlznik">
                <input
                  type="radio"
                  name="volba"
                  value="<?php echo htmlspecialchars($klucStr); ?>"
                  <?php echo ($ulozenePreAkt === $klucStr) ? "checked" : ""; ?>
                >
                <span>
                  <strong><?php echo htmlspecialchars($klucStr); ?>)</strong>
                  <?php echo htmlspecialchars((string)$text); ?>
                </span>
              </label>
            <?php endforeach; ?>
          </div>

          <div class="ovladacie-tlacidla">
            <?php if ($index > 0): ?>
              <button type="submit" name="predchadzajuca_otazka" value="1" class="btn">
                Predchádzajúca otázka
              </button>
            <?php endif; ?>

            <?php if ($index < $pocetOtazok - 1): ?>
              <button type="submit" name="dalsia_otazka" value="1" class="btn">
                Ďalšia otázka
              </button>
            <?php else: ?>
              <button type="submit" name="vyhodnotit_test" value="1" class="btn">
                Vyhodnotiť test
              </button>
            <?php endif; ?>

            <button type="submit" name="ukoncit_test" value="1" class="btn-ukoncit">
              Ukončiť test
            </button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </main>

  <?php if ($pocetOtazok > 0 && !$hotovo): ?>
    <script>
      (function () {
        let zostava = <?php echo $zostavajuceSekundy; ?>;
        const casovacEl = document.getElementById("casovac");
        const formEl = document.getElementById("form-otazka");

        function vykresliCas() {
          const minuty = Math.floor(zostava / 60);
          const sekundy = zostava % 60;
          const m = String(minuty).padStart(2, "0");
          const s = String(sekundy).padStart(2, "0");
          if (casovacEl) {
            casovacEl.textContent = m + ":" + s;
          }
        }

        vykresliCas();

        const interval = setInterval(function () {
          if (zostava <= 0) {
            clearInterval(interval);
            if (formEl) {
              const hidden = document.createElement("input");
              hidden.type = "hidden";
              hidden.name = "ukoncit_test";
              hidden.value = "1";
              formEl.appendChild(hidden);
              formEl.submit();
            }
            return;
          }
          zostava--;
          vykresliCas();
        }, 1000);
      })();
    </script>
  <?php endif; ?>

</body>
</html>
<?php
$page = 'dashboard'; $title = 'Dashboard - Weather Forecast'; $nav = 'home';
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="page">
      <div class="dash-grid">
        <article class="glass now-card">
          <div class="now-left">
            <h1 id="dCity">—</h1>
            <p class="muted" id="dRegion">&nbsp;</p>
            <div class="now-temp">
              <span class="big-icon" id="dIcon">⛅</span>
              <div><span class="temp-xl" id="dTemp">--°C</span><span class="small" id="dCond">&nbsp;</span></div>
            </div>
            <h2 id="dCond2">&nbsp;</h2>
            <p class="muted" id="dFeels">&nbsp;</p>
            <button class="btn-ghost" id="dFav" type="button">♡ Save city</button>
          </div>
          <div class="stat-panels">
            <div class="glass-in">
              <div class="stat"><svg class="i"><use href="#i-drop"/></svg><div><small>Humidity</small><b id="dHum">--</b></div></div>
              <div class="stat"><svg class="i"><use href="#i-wind"/></svg><div><small>Wind</small><b id="dWind">--</b></div></div>
            </div>
            <div class="glass-in">
              <div class="stat"><svg class="i"><use href="#i-gauge"/></svg><div><small>Pressure</small><b id="dPres">--</b></div></div>
              <div class="stat"><svg class="i"><use href="#i-eye"/></svg><div><small>Visibility</small><b id="dVis">--</b></div></div>
            </div>
          </div>
        </article>
        <article class="light-card week-card">
          <h2>7 Day Forecast</h2>
          <div class="week-cols" id="dWeek"></div>
        </article>
      </div>
      <form class="pill-search" id="dSearch" autocomplete="off">
        <svg class="i"><use href="#i-search"/></svg>
        <input type="text" id="dSearchInput" placeholder="Search city or location..." aria-label="Search city" />
        <button class="round-btn" type="submit" aria-label="Search"><svg class="i"><use href="#i-search"/></svg></button>
      </form>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>

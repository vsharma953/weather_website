<?php
$page = 'map'; $title = 'Weather Map - Weather Forecast'; $nav = 'map';
$leaflet = true;
require __DIR__ . '/includes/header.php';
?>
  <section class="view">
    <div class="map-wrap">
      <div id="leafletMap"></div>
      <div class="layer-panel glass" id="layerPanel">
        <button data-layer="temp" class="active"><svg class="i"><use href="#i-thermo"/></svg>Temperature</button>
        <button data-layer="rain"><svg class="i"><use href="#i-drop"/></svg>Precipitation</button>
        <button data-layer="wind"><svg class="i"><use href="#i-wind"/></svg>Wind</button>
        <button data-layer="pressure"><svg class="i"><use href="#i-gauge"/></svg>Pressure</button>
      </div>
      <div class="legend-card glass">
        <b>Rain Intensity</b>
        <div class="legend-bar"></div>
        <div class="legend-labels"><span>Light</span><span>Moderate</span><span>Heavy</span></div>
      </div>
      <p class="map-note" id="mapNote" hidden></p>
    </div>
  </section>
<?php require __DIR__ . '/includes/footer.php'; ?>

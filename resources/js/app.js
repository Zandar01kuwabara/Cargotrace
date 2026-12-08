import './modules/ui';

// Page modules are loaded only on pages that need them (keeps the main bundle small).
if (document.getElementById('shipment-map')) {
    import('./modules/map').then((m) => m.initShipmentMap(document.getElementById('shipment-map')));
}
if (document.getElementById('weather-box')) {
    import('./modules/weather').then((m) => m.initWeather(document.getElementById('weather-box')));
}
if (document.getElementById('dashboard-charts')) {
    import('./modules/dashboard').then((m) => m.initDashboard(document.getElementById('dashboard-charts')));
}
if (document.getElementById('geocode-btn')) {
    import('./modules/geocode').then((m) => m.initGeocode());
}

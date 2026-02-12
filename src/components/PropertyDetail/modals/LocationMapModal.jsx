import { useEffect, useRef, useState } from "react";
import { motion, AnimatePresence } from "motion/react";
import { X, Navigation, Loader, MapPin } from "lucide-react";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

// Custom property marker
const createPropertyMarker = () => {
  return L.divIcon({
    html: `<div style="font-size: 32px;">🏠</div>`,
    iconSize: [32, 32],
    iconAnchor: [16, 32],
    popupAnchor: [0, -32],
    className: "",
  });
};

// Custom selected location marker
const createSelectedMarker = () => {
  return L.divIcon({
    html: `<div style="font-size: 28px;">📍</div>`,
    iconSize: [28, 28],
    iconAnchor: [14, 28],
    popupAnchor: [0, -28],
    className: "",
  });
};

// POI markers
const poiMarkers = {
  hospital: "🏥",
  airport: "✈️",
  station: "🚉",
  museum: "🏛️",
  restaurant: "🍽️",
  cafe: "☕",
};

const createPOIMarker = (type) => {
  return L.divIcon({
    html: `<div style="font-size: 20px;">${poiMarkers[type] || "📍"}</div>`,
    iconSize: [20, 20],
    iconAnchor: [10, 20],
    popupAnchor: [0, -20],
    className: "",
  });
};

export function LocationMapModal({
  isOpen,
  onClose,
  latitude,
  longitude,
  location,
}) {
  const mapRef = useRef(null);
  const mapInstanceRef = useRef(null);
  const markerRef = useRef(null);
  const selectedMarkerRef = useRef(null);
  const radiusCircleRef = useRef(null);
  const routePolylineRef = useRef(null);
  const poiMarkersRef = useRef([]);

  const [selectedLocation, setSelectedLocation] = useState(null);
  const [distance, setDistance] = useState(null);
  const [loadingRoute, setLoadingRoute] = useState(false);
  const [poiStats, setPOIStats] = useState({});

  const lat = parseFloat(latitude) || -40.9006;
  const lng = parseFloat(longitude) || 174.886;
  const MAX_DISTANCE_KM = 100;

  // Calculate distance between two coordinates
  const calculateDistance = (lat1, lng1, lat2, lng2) => {
    const R = 6371;
    const dLat = (lat2 - lat1) * (Math.PI / 180);
    const dLng = (lng2 - lng1) * (Math.PI / 180);
    const a =
      Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(lat1 * (Math.PI / 180)) *
        Math.cos(lat2 * (Math.PI / 180)) *
        Math.sin(dLng / 2) *
        Math.sin(dLng / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
  };

  // Fetch POIs from Overpass API
  const fetchPOIs = async (mapInstance) => {
    // Don't attempt to fetch if map is not ready
    if (!mapInstance || !mapRef.current) return;

    try {
      const south = lat - 0.2;
      const west = lng - 0.2;
      const north = lat + 0.2;
      const east = lng + 0.2;

      const query = `[out:json];(node["amenity"="hospital"](${south},${west},${north},${east});node["aeroway"="aerodrome"](${south},${west},${north},${east});node["railway"="station"](${south},${west},${north},${east});node["tourism"="museum"](${south},${west},${north},${east}););out center;`;

      const response = await fetch("https://overpass-api.de/api/interpreter", {
        method: "POST",
        body: query,
      });

      const data = await response.json();

      const stats = {
        hospital: { count: 0, minDistance: Infinity },
        airport: { count: 0, minDistance: Infinity },
        station: { count: 0, minDistance: Infinity },
        museum: { count: 0, minDistance: Infinity },
      };

      if (data.elements && data.elements.length > 0 && mapInstance) {
        data.elements.forEach((element) => {
          if (!element.lat || !element.lon || !mapInstance) return;

          const poiLat = element.lat;
          const poiLng = element.lon;
          let type = "museum";

          if (element.tags?.amenity === "hospital") type = "hospital";
          else if (element.tags?.aeroway === "aerodrome") type = "airport";
          else if (element.tags?.railway === "station") type = "station";

          const dist = calculateDistance(lat, lng, poiLat, poiLng);

          const icon = createPOIMarker(type);
          if (icon && mapInstance) {
            try {
              const marker = L.marker([poiLat, poiLng], { icon })
                .addTo(mapInstance)
                .bindPopup(element.tags?.name || type);

              marker.on("click", () => {
                setSelectedLocation({
                  lat: poiLat,
                  lng: poiLng,
                  name: element.tags?.name || type,
                });
                fetchAndDrawRoute(lat, lng, poiLat, poiLng, mapInstance);
              });

              poiMarkersRef.current.push(marker);
            } catch (err) {
              console.warn("Could not add POI marker:", err);
            }
          }

          stats[type].count += 1;
          stats[type].minDistance = Math.min(stats[type].minDistance, dist);
        });

        Object.keys(stats).forEach((key) => {
          if (stats[key].count > 0 && stats[key].minDistance !== Infinity) {
            stats[key].closest = stats[key].minDistance.toFixed(1) + " km";
          }
        });

        setPOIStats(stats);
      }
    } catch (error) {
      console.error("Error fetching POIs:", error);
    }
  };

  // Fetch route from OSRM
  const fetchAndDrawRoute = async (startLat, startLng, endLat, endLng, map) => {
    setLoadingRoute(true);
    try {
      const response = await fetch(
        `https://router.project-osrm.org/route/v1/driving/${startLng},${startLat};${endLng},${endLat}?overview=full&geometries=geojson`,
      );
      const data = await response.json();

      if (data.routes && data.routes.length > 0) {
        const route = data.routes[0];
        const routeDistance = route.distance / 1000;

        setDistance(routeDistance);

        const coordinates = route.geometry.coordinates.map((coord) => [
          coord[1],
          coord[0],
        ]);

        if (routePolylineRef.current && map) {
          map.removeLayer(routePolylineRef.current);
        }

        routePolylineRef.current = L.polyline(coordinates, {
          color: "hsl(var(--accent))",
          weight: 5,
          opacity: 0.8,
          lineCap: "round",
          lineJoin: "round",
        }).addTo(map);

        const bounds = L.latLngBounds(coordinates);
        map.fitBounds(bounds.pad(0.1));
      }
    } catch (error) {
      console.error("Error fetching route:", error);
      const routeDistance = calculateDistance(
        startLat,
        startLng,
        endLat,
        endLng,
      );
      setDistance(routeDistance);
    } finally {
      setLoadingRoute(false);
    }
  };

  // Initialize map
  useEffect(() => {
    if (!isOpen || !mapRef.current) return;

    // Delay to ensure DOM is fully rendered and modal is visible
    const timer = setTimeout(() => {
      // Destroy existing map completely
      if (mapInstanceRef.current) {
        mapInstanceRef.current.off();
        mapInstanceRef.current.remove();
        mapInstanceRef.current = null;
      }

      // Clear old markers
      poiMarkersRef.current.forEach((marker) => {
        try {
          marker.remove?.();
        } catch (e) {
          // ignore
        }
      });
      poiMarkersRef.current = [];

      // Clear map container
      if (mapRef.current) {
        mapRef.current.classList.remove("leaflet-container");
        mapRef.current.innerHTML = "";
      }

      // Create new map instance
      const map = L.map(mapRef.current, {
        preferCanvas: true,
      });

      map.setView([lat, lng], 13);

      // Force a resize after a brief delay to ensure proper rendering
      setTimeout(() => {
        map.invalidateSize();
      }, 50);

      // Add tile layer using OpenStreetMap
      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution:
          '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        subdomains: "abc",
        maxZoom: 19,
        minZoom: 0,
      }).addTo(map);

      // Add property marker
      markerRef.current = L.marker([lat, lng], {
        icon: createPropertyMarker(),
      })
        .addTo(map)
        .bindPopup(`<strong>${location || "Property"}</strong>`)
        .openPopup();

      // Draw radius circle
      radiusCircleRef.current = L.circle([lat, lng], {
        radius: MAX_DISTANCE_KM * 1000,
        color: "hsl(var(--accent))",
        weight: 2,
        opacity: 0.3,
        fill: true,
        fillColor: "hsl(var(--accent))",
        fillOpacity: 0.05,
      }).addTo(map);

      // Fetch POIs after map is ready
      fetchPOIs(map);

      // Handle map clicks
      const handleMapClick = (e) => {
        const clickedLat = e.latlng.lat;
        const clickedLng = e.latlng.lng;
        const distanceKm = calculateDistance(lat, lng, clickedLat, clickedLng);

        if (distanceKm <= MAX_DISTANCE_KM) {
          if (selectedMarkerRef.current) {
            map.removeLayer(selectedMarkerRef.current);
          }
          if (routePolylineRef.current) {
            map.removeLayer(routePolylineRef.current);
          }

          selectedMarkerRef.current = L.marker([clickedLat, clickedLng], {
            icon: createSelectedMarker(),
          })
            .addTo(map)
            .bindPopup(
              `<div>
                <strong>Selected Location</strong>
                <p style="margin: 4px 0 0 0; font-size: 12px;">Distance: ${distanceKm.toFixed(2)} km</p>
              </div>`,
              { autoClose: false, closeButton: true },
            );

          routePolylineRef.current = L.polyline(
            [
              [lat, lng],
              [clickedLat, clickedLng],
            ],
            {
              color: "hsl(var(--accent))",
              weight: 3,
              opacity: 0.7,
              dashArray: "5, 5",
            },
          ).addTo(map);

          const group = L.featureGroup([
            markerRef.current,
            selectedMarkerRef.current,
          ]);
          map.fitBounds(group.getBounds().pad(0.1));

          setSelectedLocation({ lat: clickedLat, lng: clickedLng });
          setDistance(distanceKm);

          fetchAndDrawRoute(lat, lng, clickedLat, clickedLng, map);
        } else {
          alert(
            `Location is ${distanceKm.toFixed(2)} km away. Maximum allowed distance is ${MAX_DISTANCE_KM} km.`,
          );
        }
      };

      map.on("click", handleMapClick);
      mapInstanceRef.current = map;
    }, 300);

    return () => {
      clearTimeout(timer);
      if (mapInstanceRef.current) {
        mapInstanceRef.current.off();
        mapInstanceRef.current.remove();
        mapInstanceRef.current = null;
      }
      poiMarkersRef.current = [];
    };
  }, [isOpen, lat, lng, location]);

  return (
    <AnimatePresence>
      {isOpen && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          onClick={onClose}
          className="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
        >
          <motion.div
            initial={{ scale: 0.95, opacity: 0 }}
            animate={{ scale: 1, opacity: 1 }}
            exit={{ scale: 0.95, opacity: 0 }}
            onClick={(e) => e.stopPropagation()}
            className="bg-background rounded-3xl w-full max-w-5xl max-h-[90vh] overflow-hidden shadow-2xl border border-border flex flex-col"
            style={{ height: "90vh", maxHeight: "90vh" }}
          >
            {/* Header */}
            <div className="flex justify-between items-center p-6 border-b border-border flex-shrink-0">
              <h2 className="text-2xl font-serif text-foreground">
                Explore Location
              </h2>
              <button
                onClick={onClose}
                className="p-2 hover:bg-secondary rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-6 h-6 text-foreground" />
              </button>
            </div>

            {/* Map */}
            <div
              className="overflow-hidden relative leaflet-map-container"
              style={{
                height: "560px",
                width: "100%",
                zIndex: 10,
                position: "relative",
                flexShrink: 0,
              }}
            >
              <div
                ref={mapRef}
                className="leaflet-map-inner"
                style={{
                  width: "100%",
                  height: "100%",
                  zIndex: 10,
                  position: "absolute",
                  top: 0,
                  left: 0,
                }}
              />
            </div>

            {/* Info Bar */}
            <div className="bg-background border-t border-border p-6 flex-shrink-0 overflow-y-auto max-h-32">
              <div className="max-w-5xl mx-auto">
                {loadingRoute && (
                  <div className="flex items-center justify-center gap-2 py-2">
                    <Loader className="w-4 h-4 animate-spin text-accent" />
                    <span className="text-sm text-foreground/80">
                      Calculating route...
                    </span>
                  </div>
                )}

                {selectedLocation && distance !== null && (
                  <motion.div
                    initial={{ opacity: 0, y: 10 }}
                    animate={{ opacity: 1, y: 0 }}
                    className="space-y-4"
                  >
                    <div>
                      <p className="text-sm text-foreground/60 mb-1">
                        Selected Location
                      </p>
                      <p className="font-medium text-foreground">
                        {selectedLocation.name}
                      </p>
                      <p className="text-sm text-accent font-semibold">
                        Distance: {distance.toFixed(2)} km
                      </p>
                    </div>
                  </motion.div>
                )}

                {Object.keys(poiStats).length > 0 && (
                  <div className="grid grid-cols-2 md:grid-cols-5 gap-4 pt-4 border-t border-border">
                    {Object.entries(poiStats).map(([type, data]) =>
                      data.count > 0 ? (
                        <div key={type}>
                          <p className="text-xs text-foreground/60 mb-1 capitalize">
                            {type}
                          </p>
                          <p className="font-bold text-foreground">
                            {data.count}
                          </p>
                          {data.closest && (
                            <p className="text-xs text-accent">
                              {data.closest}
                            </p>
                          )}
                        </div>
                      ) : null,
                    )}
                  </div>
                )}

                <p className="text-xs text-foreground/60 mt-4">
                  💡 Click on the map to select a location • 📍 Markers show
                  nearby attractions
                </p>
              </div>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}

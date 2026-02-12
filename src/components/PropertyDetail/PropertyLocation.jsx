import { useState, useEffect, useRef } from "react";
import { motion } from "motion/react";
import { MapPin, Copy, Check, Navigation, ChevronDown } from "lucide-react";
import L from "leaflet";
import "leaflet/dist/leaflet.css";

// Custom marker icon
const createPropertyMarker = () => {
  return L.divIcon({
    html: `<div style="font-size: 32px;">🏠</div>`,
    iconSize: [32, 32],
    iconAnchor: [16, 32],
    popupAnchor: [0, -32],
    className: "",
  });
};

export function PropertyLocation({
  propertyData,
  onViewMore,
  onMapExpand,
  nearbyPlaces = [],
  landmarks = [],
}) {
  const [copied, setCopied] = useState(false);
  const [expandedPlaces, setExpandedPlaces] = useState(false);
  const [expandedLandmarks, setExpandedLandmarks] = useState(false);
  const mapRef = useRef(null);
  const mapInstanceRef = useRef(null);

  const copyAddress = () => {
    navigator.clipboard.writeText(propertyData.location_address || "");
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  // Initialize map
  useEffect(() => {
    if (!mapRef.current) return;

    // Destroy existing map
    if (mapInstanceRef.current) {
      mapInstanceRef.current.remove();
      mapInstanceRef.current = null;
    }

    if (mapRef.current) {
      mapRef.current.classList.remove("leaflet-container");
      mapRef.current.innerHTML = "";
    }

    const lat = parseFloat(propertyData.location_latitude) || -40.9006;
    const lng = parseFloat(propertyData.location_longitude) || 174.886;

    // Create map
    const map = L.map(mapRef.current).setView([lat, lng], 14);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      attribution: "&copy; OpenStreetMap contributors",
      maxZoom: 19,
    }).addTo(map);

    // Add property marker
    L.marker([lat, lng], { icon: createPropertyMarker() })
      .addTo(map)
      .bindPopup(`<strong>${propertyData.location_city}</strong>`)
      .openPopup();

    mapInstanceRef.current = map;

    return () => {
      if (mapInstanceRef.current) {
        mapInstanceRef.current.remove();
        mapInstanceRef.current = null;
      }
    };
  }, [
    propertyData.location_latitude,
    propertyData.location_longitude,
    propertyData.location_city,
  ]);

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      id="location"
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Location
      </h2>

      {/* Map */}
      <motion.div
        initial={{ opacity: 0, scale: 0.95 }}
        whileInView={{ opacity: 1, scale: 1 }}
        viewport={{ once: true }}
        className="rounded-2xl overflow-hidden mb-8 border border-border shadow-lg"
      >
        <div ref={mapRef} className="w-full h-96 bg-secondary" />
        <div className="bg-background px-4 md:px-6 py-4 border-t border-border flex items-center justify-between flex-wrap gap-3">
          <div className="flex items-center gap-3">
            <Navigation className="w-5 h-5 text-accent flex-shrink-0" />
            <p className="text-sm text-foreground/80">
              Click expand to explore the area and nearby attractions
            </p>
          </div>
          <motion.button
            onClick={onMapExpand}
            whileHover={{ scale: 1.05 }}
            whileTap={{ scale: 0.95 }}
            className="px-4 py-2 bg-accent text-accent-foreground rounded-lg hover:opacity-90 transition-opacity font-medium text-sm"
          >
            Expand Map
          </motion.button>
        </div>
      </motion.div>

      {/* Location Details */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
        <motion.div
          initial={{ opacity: 0, x: -20 }}
          whileInView={{ opacity: 1, x: 0 }}
          viewport={{ once: true }}
          className="space-y-6"
        >
          <div>
            <h3 className="text-lg font-medium text-foreground mb-2">City</h3>
            <p className="text-foreground/80">{propertyData.location_city}</p>
          </div>

          <div>
            <h3 className="text-lg font-medium text-foreground mb-2">
              Address
            </h3>
            <p className="text-foreground/80 break-words mb-3">
              {propertyData.location_address}
            </p>
            <button
              onClick={copyAddress}
              className="inline-flex items-center gap-2 px-4 py-2 bg-accent/10 hover:bg-accent/20 text-accent rounded-lg transition-colors cursor-pointer"
            >
              {copied ? (
                <>
                  <Check className="w-4 h-4" />
                  Copied!
                </>
              ) : (
                <>
                  <Copy className="w-4 h-4" />
                  Copy Address
                </>
              )}
            </button>
          </div>

          {propertyData.location_description && (
            <div>
              <h3 className="text-lg font-medium text-foreground mb-2">
                About this location
              </h3>
              <p className="text-foreground/80 line-clamp-4">
                {propertyData.location_description}
              </p>
              {propertyData.location_description.length > 150 && (
                <button
                  onClick={onViewMore}
                  className="mt-3 text-accent hover:text-accent/80 font-medium transition-colors"
                >
                  Read More →
                </button>
              )}
            </div>
          )}
        </motion.div>

        <motion.div
          initial={{ opacity: 0, x: 20 }}
          whileInView={{ opacity: 1, x: 0 }}
          viewport={{ once: true }}
          className="bg-secondary/50 p-6 rounded-xl border border-border"
        >
          <h3 className="text-lg font-medium text-foreground mb-4">
            Location Info
          </h3>
          <div className="space-y-4 text-sm text-foreground/80">
            <div>
              <p className="font-medium text-foreground mb-1">Coordinates</p>
              <p className="font-mono text-xs">
                {propertyData.location_latitude?.toFixed(4)},{" "}
                {propertyData.location_longitude?.toFixed(4)}
              </p>
            </div>
            <div className="pt-4 border-t border-border">
              <p className="text-xs text-foreground/60">
                📍 Use the expanded map view to explore nearby attractions,
                restaurants, and landmarks
              </p>
            </div>
          </div>
        </motion.div>
      </div>

      {/* Nearby Places */}
      {nearbyPlaces && nearbyPlaces.length > 0 && (
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="mb-8"
        >
          <h3 className="text-2xl font-serif text-foreground mb-6">
            Nearby Attractions
          </h3>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {nearbyPlaces
              .slice(0, expandedPlaces ? undefined : 4)
              .map((place, idx) => (
                <motion.div
                  key={idx}
                  initial={{ opacity: 0, y: 10 }}
                  whileInView={{ opacity: 1, y: 0 }}
                  viewport={{ once: true }}
                  transition={{ delay: idx * 0.05 }}
                  className="p-4 bg-secondary/50 rounded-xl border border-border hover:border-accent/30 transition-colors"
                >
                  <div className="flex items-start gap-3">
                    <span className="text-2xl flex-shrink-0">📍</span>
                    <div className="flex-1">
                      <h4 className="font-medium text-foreground mb-1">
                        {place.name}
                      </h4>
                      {place.distance && (
                        <p className="text-sm text-foreground/60 mb-2">
                          {place.distance}
                        </p>
                      )}
                      {place.description && (
                        <p className="text-sm text-foreground/80">
                          {place.description}
                        </p>
                      )}
                    </div>
                  </div>
                </motion.div>
              ))}
          </div>

          {nearbyPlaces.length > 4 && (
            <button
              onClick={() => setExpandedPlaces(!expandedPlaces)}
              className="mt-6 px-6 py-3 bg-secondary hover:bg-secondary/80 text-foreground rounded-lg transition-colors flex items-center gap-2 mx-auto border border-border cursor-pointer"
            >
              {expandedPlaces
                ? "Show Less"
                : `Show All ${nearbyPlaces.length} Places`}
              <ChevronDown
                className={`w-5 h-5 transition-transform ${expandedPlaces ? "rotate-180" : ""}`}
              />
            </button>
          )}
        </motion.div>
      )}

      {/* Landmarks */}
      {landmarks && landmarks.length > 0 && (
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          className="pt-8 border-t border-border"
        >
          <h3 className="text-2xl font-serif text-foreground mb-6">
            Nearby Landmarks
          </h3>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {(expandedLandmarks ? landmarks : landmarks.slice(0, 6)).map(
              (landmark, idx) => (
                <motion.div
                  key={idx}
                  initial={{ opacity: 0, y: 10 }}
                  whileInView={{ opacity: 1, y: 0 }}
                  viewport={{ once: true }}
                  transition={{ delay: idx * 0.05 }}
                  className="p-4 bg-secondary/50 rounded-xl border border-border hover:border-accent/30 transition-colors"
                >
                  <div className="flex items-start gap-3">
                    <MapPin className="w-5 h-5 text-accent flex-shrink-0 mt-0.5" />
                    <div className="flex-1">
                      <h4 className="font-medium text-foreground mb-1">
                        {landmark.name}
                      </h4>
                      {landmark.distance && (
                        <p className="text-sm text-foreground/60 mb-2">
                          {landmark.distance}
                        </p>
                      )}
                      {landmark.description && (
                        <p className="text-sm text-foreground/80">
                          {landmark.description}
                        </p>
                      )}
                    </div>
                  </div>
                </motion.div>
              ),
            )}
          </div>
          {landmarks.length > 6 && (
            <button
              onClick={() => setExpandedLandmarks(!expandedLandmarks)}
              className="mt-4 px-4 py-2 text-accent hover:text-accent/80 font-medium transition-colors flex items-center gap-2"
            >
              {expandedLandmarks
                ? "Show Less"
                : `Show More (+${landmarks.length - 6})`}
              <ChevronDown
                className={`w-4 h-4 transition-transform ${expandedLandmarks ? "rotate-180" : ""}`}
              />
            </button>
          )}
        </motion.div>
      )}
    </motion.section>
  );
}

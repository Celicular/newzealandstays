import { useEffect, useRef, useImperativeHandle, forwardRef } from "react";
import L from "leaflet";
import "leaflet/dist/leaflet.css";
import "leaflet.markercluster/dist/MarkerCluster.css";
import "leaflet.markercluster/dist/MarkerCluster.Default.css";
import "leaflet.markercluster";

const PropertyMap = forwardRef(function PropertyMap(
  { properties, selectedLocation },
  ref,
) {
  const mapContainer = useRef(null);
  const map = useRef(null);
  const markersGroup = useRef(null);
  const markersMap = useRef({});

  useEffect(() => {
    // Initialize map
    if (!map.current && mapContainer.current) {
      map.current = L.map(mapContainer.current).setView(
        [
          selectedLocation?.location_lat || -40.9,
          selectedLocation?.location_lon || 174.886,
        ],
        5,
      );

      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution:
          '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19,
      }).addTo(map.current);
    }

    // Clear existing markers
    if (markersGroup.current) {
      map.current.removeLayer(markersGroup.current);
    }
    markersMap.current = {};

    // Create marker cluster group
    markersGroup.current = L.markerClusterGroup({
      maxClusterRadius: 80,
      iconCreateFunction: (cluster) => {
        const count = cluster.getChildCount();
        return L.divIcon({
          html: `
            <div class="cluster-badge">
              <span>${count}</span>
            </div>
          `,
          className: "cluster-icon",
          iconSize: L.point(44, 44),
        });
      },
    });

    // Add markers for each property
    properties.forEach((property) => {
      if (property.location_latitude && property.location_longitude) {
        const marker = L.marker(
          [
            parseFloat(property.location_latitude),
            parseFloat(property.location_longitude),
          ],
          {
            icon: L.divIcon({
              html: `
                <div class="custom-marker">
                  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2C6.48 2 2 6.48 2 12c0 9 10 20 10 20s10-11 10-20c0-5.52-4.48-10-10-10zm0 15c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5z"/>
                  </svg>
                </div>
              `,
              className: "custom-marker-icon",
              iconSize: [40, 48],
              iconAnchor: [20, 48],
              popupAnchor: [0, -48],
            }),
          },
        );

        // Get property image
        const imageUrl = property.images?.[0]?.image_url
          ? `https://bookholidayrental.com/${property.images[0].image_url}`
          : "https://via.placeholder.com/300x200?text=No+Image";

        // Create popup with property image and name
        const popupContent = `
          <div class="map-property-popup">
            <div class="popup-image-container">
              <img src="${imageUrl}" alt="${property.title}" class="popup-image" />
            </div>
            <div class="popup-content">
              <h4 class="popup-title">${property.title}</h4>
              <p class="popup-location">${property.location_city}</p>
              <p class="popup-price">$${parseFloat(property.base_price).toFixed(0)}/night</p>
            </div>
          </div>
        `;

        const popup = L.popup({
          closeButton: true,
          autoClose: false,
          closeOnClick: false,
          maxWidth: 280,
        }).setContent(popupContent);

        marker.bindPopup(popup);
        marker.on("mouseover", () => marker.openPopup());
        marker.on("mouseout", () => marker.closePopup());

        // Click to open property
        marker.on("click", () => {
          window.open(`/#/property/${property.id}`, "_blank");
        });

        markersGroup.current.addLayer(marker);
        markersMap.current[property.id] = marker;
      }
    });

    // Add the marker cluster group to the map
    map.current.addLayer(markersGroup.current);

    // Fit bounds to show all markers
    if (properties.length > 0) {
      const bounds = markersGroup.current.getBounds();
      if (bounds.isValid()) {
        map.current.fitBounds(bounds, { padding: [50, 50] });
      }
    }
  }, [properties, selectedLocation]);

  // Expose zoom to marker method
  useImperativeHandle(ref, () => ({
    zoomToProperty: (propertyId) => {
      const marker = markersMap.current[propertyId];
      if (marker && map.current) {
        // Close any open popups
        map.current.closePopup();

        // Zoom to marker with animation
        map.current.setView(marker.getLatLng(), 16, {
          animate: true,
          duration: 1,
        });

        // Open popup
        marker.openPopup();
      }
    },
  }));

  return (
    <div className="w-full h-full rounded-3xl overflow-hidden shadow-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900">
      <div
        ref={mapContainer}
        className="w-full h-full"
      />

      <style>{`
        .custom-marker svg {
          width: 100%;
          height: 100%;
          color: var(--muted-gold);
          filter: drop-shadow(0 3px 6px rgba(0, 0, 0, 0.25));
          transition: all 0.2s ease;
        }

        .custom-marker-icon:hover svg {
          filter: drop-shadow(0 4px 8px var(--muted-gold, #bfa76a), 0.4));
          transform: scale(1.15);
        }

        .cluster-badge {
          display: flex;
          align-items: center;
          justify-content: center;
          width: 44px;
          height: 44px;
          background: linear-gradient(135deg, var(--muted-gold), var(--soft-stone));
          border-radius: 50%;
          color: white;
          font-weight: bold;
          font-size: 14px;
          border: 3px solid white;
          box-shadow: 0 4px 12px var(--muted-gold, #bfa76a), 0.3));
          cursor: pointer;
          transition: all 0.3s ease;
        }

        .cluster-badge:hover {
          transform: scale(1.1);
          box-shadow: 0 6px 16px var(--muted-gold, #bfa76a), 0.4));
        }

        .map-property-popup {
          font-family: inherit;
          width: 280px;
        }

        .popup-image-container {
          width: 100%;
          height: 150px;
          overflow: hidden;
          border-radius: 8px 8px 0 0;
        }

        .popup-image {
          width: 100%;
          height: 100%;
          object-fit: cover;
        }

        .popup-content {
          padding: 12px;
          background: white;
          border-radius: 0 0 8px 8px;
        }

        .popup-title {
          font-weight: 600;
          font-size: 14px;
          color: #1a1a1a;
          margin-bottom: 4px;
          line-height: 1.3;
        }

        .popup-location {
          font-size: 12px;
          color: #666;
          margin-bottom: 6px;
        }

        .popup-price {
          font-weight: 700;
          color: #d4af37;
          font-size: 13px;
        }

        .leaflet-popup-content-wrapper {
          border-radius: 12px;
          box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
          border: none;
          padding: 0;
        }

        .leaflet-popup-content {
          margin: 0;
          padding: 0;
        }
      `}</style>
    </div>
  );
});

PropertyMap.displayName = "PropertyMap";

export default PropertyMap;

import { useState, useEffect } from "react";
import { useParams, useNavigate } from "react-router-dom";
import { motion } from "motion/react";
import { ChevronLeft } from "lucide-react";
import propertyAPI from "@/api/propertyAPI";
import { useCurrency } from "@/context/CurrencyContext";
import { useWishlist } from "@/context/WishlistContext";
import { useAuth } from "@/context/AuthContext";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";

// Components
import { PropertyGallery } from "@/components/PropertyDetail/PropertyGallery";
import { PropertyNavigation } from "@/components/PropertyDetail/PropertyNavigation";
import { PropertyYourStay } from "@/components/PropertyDetail/PropertyYourStay";
import { PropertyDates } from "@/components/PropertyDetail/PropertyDates";
import { PropertyLocation } from "@/components/PropertyDetail/PropertyLocation";
import { PropertyRooms } from "@/components/PropertyDetail/PropertyRooms";
import { PropertyAmenities } from "@/components/PropertyDetail/PropertyAmenities";
import { PropertyCustomAmenities } from "@/components/PropertyDetail/PropertyCustomAmenities";
import { PropertyHighlights } from "@/components/PropertyDetail/PropertyHighlights";
import { PropertyPolicies } from "@/components/PropertyDetail/PropertyPolicies";
import { PropertyRules } from "@/components/PropertyDetail/PropertyRules";
import { PropertyReviews } from "@/components/PropertyDetail/PropertyReviews";
import { PropertyPricing } from "@/components/PropertyDetail/PropertyPricing";
import { PropertyVideos } from "@/components/PropertyDetail/PropertyVideos";
import { PropertySeasonalPricing } from "@/components/PropertyDetail/PropertySeasonalPricing";
import { SimilarProperties } from "@/components/PropertyDetail/SimilarProperties";
import { BookingSidebar } from "@/components/PropertyDetail/BookingSidebar";
import { BookingSidebarMobile } from "@/components/PropertyDetail/BookingSidebarMobile";
import { WishlistSelectionModal } from "@/components/Wishlist";

// Modals
import { GalleryModal } from "@/components/PropertyDetail/modals/GalleryModal";
import { CalendarModal } from "@/components/PropertyDetail/modals/CalendarModal";
import { AmenitiesModal } from "@/components/PropertyDetail/modals/AmenitiesModal";
import { DescriptionModal } from "@/components/PropertyDetail/modals/DescriptionModal";
import { LocationModal } from "@/components/PropertyDetail/modals/LocationModal";
import { LocationMapModal } from "@/components/PropertyDetail/modals/LocationMapModal";
import { RulesModal } from "@/components/PropertyDetail/modals/RulesModal";
import { PoliciesModal } from "@/components/PropertyDetail/modals/PoliciesModal";
import { ReviewsModal } from "@/components/PropertyDetail/modals/ReviewsModal";
import { VideoModal } from "@/components/PropertyDetail/modals/VideoModal";
import { BookingModal } from "@/components/PropertyDetail/modals/BookingModal";

export function PropertyDetailPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { currency, symbol, convertPrice } = useCurrency();
  const { isPropertySaved, addProperty } = useWishlist();
  const { isLoggedIn } = useAuth();

  // Main state
  const [propertyData, setPropertyData] = useState(null);
  const [relevantProperties, setRelevantProperties] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Booking state
  const [selectedDates, setSelectedDates] = useState({
    start: null,
    end: null,
  });
  const [guestCount, setGuestCount] = useState(2);

  // UI state
  const [activeSection, setActiveSection] = useState("overview");
  const [galleryIndex, setGalleryIndex] = useState(0);
  const [showWishlistModal, setShowWishlistModal] = useState(false);
  const isSaved = propertyData ? isPropertySaved(propertyData.id) : false;

  // Modal states
  const [isGalleryModalOpen, setIsGalleryModalOpen] = useState(false);
  const [isCalendarModalOpen, setIsCalendarModalOpen] = useState(false);
  const [isAmenitiesModalOpen, setIsAmenitiesModalOpen] = useState(false);
  const [isDescriptionModalOpen, setIsDescriptionModalOpen] = useState(false);
  const [isLocationModalOpen, setIsLocationModalOpen] = useState(false);
  const [isLocationMapModalOpen, setIsLocationMapModalOpen] = useState(false);
  const [isRulesModalOpen, setIsRulesModalOpen] = useState(false);
  const [isPoliciesModalOpen, setIsPoliciesModalOpen] = useState(false);
  const [isReviewsModalOpen, setIsReviewsModalOpen] = useState(false);
  const [isVideoModalOpen, setIsVideoModalOpen] = useState(false);
  const [selectedVideoUrl, setSelectedVideoUrl] = useState(null);
  const [selectedVideoFileName, setSelectedVideoFileName] = useState(null);
  const [isBookingModalOpen, setIsBookingModalOpen] = useState(false);

  // Fetch property data on mount
  useEffect(() => {
    const fetchPropertyData = async () => {
      try {
        setLoading(true);
        const propertyResponse = await propertyAPI.getPropertyDetail(id);

        if (propertyResponse.success && propertyResponse.data) {
          setPropertyData(propertyResponse.data);
        } else {
          setError("Failed to load property");
        }

        // Fetch similar properties
        try {
          const relevantResponse = await propertyAPI.getRelevantProperties(
            id,
            4,
          );
          if (relevantResponse.success) {
            setRelevantProperties(relevantResponse.data || []);
          }
        } catch (err) {
          console.warn("Could not fetch similar properties:", err);
        }
      } catch (err) {
        console.error("Error fetching property:", err);
        setError(err.message || "Failed to load property details");
      } finally {
        setLoading(false);
      }
    };

    if (id) {
      fetchPropertyData();
    }
  }, [id]);

  // Scroll detection to highlight active section
  useEffect(() => {
    const sectionIds = [
      "overview",
      "dates",
      "rooms",
      "highlights",
      "amenities",
      "location",
      "pricing",
      "rules",
      "policies",
      "reviews",
      "similar",
    ];

    const observerOptions = {
      root: null,
      rootMargin: "-200px 0px -60% 0px",
      threshold: 0,
    };

    const observerCallback = (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          setActiveSection(entry.target.id);
        }
      });
    };

    const observer = new IntersectionObserver(
      observerCallback,
      observerOptions,
    );

    setTimeout(() => {
      sectionIds.forEach((sectionId) => {
        const element = document.getElementById(sectionId);
        if (element) {
          observer.observe(element);
        }
      });
    }, 100);

    return () => {
      observer.disconnect();
    };
  }, []);

  // Handle save for wishlist
  const handleSaveClick = () => {
    setShowWishlistModal(true);
  };

  const handleWishlistSelect = async (wishlistId) => {
    if (propertyData) {
      await addProperty(wishlistId, propertyData.id);
    }
  };

  // Handle navigation click - scroll to section
  const handleSectionClick = (sectionId) => {
    const element = document.getElementById(sectionId);
    if (element) {
      const navHeight = 120;
      const elementPosition =
        element.getBoundingClientRect().top + window.pageYOffset - navHeight;
      window.scrollTo({
        top: elementPosition,
        behavior: "smooth",
      });
      setActiveSection(sectionId);
    }
  };

  // Handle reserve button click
  const handleReserveClick = () => {
    // Check if user is logged in
    if (!isLoggedIn) {
      navigate(`/auth?returnTo=/property/${id}`);
      return;
    }

    // Validation checks
    if (!selectedDates.start || !selectedDates.end) {
      alert("Please select check-in and check-out dates");
      setIsCalendarModalOpen(true);
      return;
    }

    // Calculate nights
    const nights = Math.ceil(
      (new Date(selectedDates.end) - new Date(selectedDates.start)) /
        (1000 * 60 * 60 * 24),
    );

    // Check minimum stay
    const minimumStay = propertyData?.minimum_stay || 1;
    if (nights < minimumStay) {
      alert(
        `Minimum stay is ${minimumStay} night${minimumStay > 1 ? "s" : ""}. You selected ${nights} night${nights > 1 ? "s" : ""}`,
      );
      return;
    }

    // Check guest count
    const maxGuests = propertyData?.guests_max || 1;
    if (guestCount > maxGuests) {
      alert(`Maximum guests allowed is ${maxGuests}`);
      return;
    }

    // Open booking modal
    setIsBookingModalOpen(true);
  };

  if (loading) {
    return (
      <>
        <Navbar />
        <main className="min-h-screen bg-background text-foreground flex items-center justify-center">
          <motion.div
            animate={{ opacity: [0.5, 1, 0.5] }}
            transition={{ duration: 2, repeat: Infinity }}
          >
            <p className="text-lg font-medium">Loading property details...</p>
          </motion.div>
        </main>
        <Footer />
      </>
    );
  }

  if (error || !propertyData) {
    return (
      <>
        <Navbar isTransparent={false} />
        <main className="min-h-screen bg-background text-foreground flex flex-col items-center justify-center gap-6">
          <div className="text-center">
            <p className="text-lg font-medium text-destructive mb-4">
              {error || "Property not found"}
            </p>
            <button
              onClick={() => navigate("/#/listings")}
              className="inline-flex items-center gap-2 px-6 py-3 bg-accent text-accent-foreground rounded-lg hover:opacity-90 transition-opacity"
            >
              <ChevronLeft className="w-4 h-4" />
              Back to Listings
            </button>
          </div>
        </main>
        <Footer />
      </>
    );
  }

  const imageUrls =
    propertyData.images?.map(
      (img) => `https://bookholidayrental.com/${img.image_url}`,
    ) || [];

  const sections = [
    { id: "overview", label: "Overview" },
    { id: "dates", label: "Dates" },
    { id: "rooms", label: "Rooms" },
    { id: "highlights", label: "Highlights" },
    { id: "amenities", label: "Amenities" },
    { id: "location", label: "Location" },
    { id: "pricing", label: "Pricing" },
    { id: "rules", label: "Rules" },
    { id: "policies", label: "Policies" },
    { id: "reviews", label: "Reviews" },
    { id: "similar", label: "Similar Properties" },
  ];

  return (
    <>
      <Navbar isTransparent={false} />
      <main className="min-h-screen bg-background text-foreground mt-[70px]">
        {/* Gallery - Full Width */}
        <div className="w-full bg-background">
          <div className="max-w-7xl mx-auto px-6 py-12">
            <motion.div
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
            >
              <PropertyGallery
                images={imageUrls}
                title={propertyData.title}
                onViewAll={() => setIsGalleryModalOpen(true)}
              />
            </motion.div>
          </div>
        </div>

        {/* Property Navigation - Sticky */}
        <PropertyNavigation
          sections={sections}
          activeSection={activeSection}
          onSectionClick={handleSectionClick}
        />

        {/* Main Content with Sidebar */}
        <div className="max-w-7xl mx-auto px-6 py-12">
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {/* Main Content */}
            <div className="lg:col-span-2 space-y-12">
              {/* Overview Section */}
              <div id="overview">
                {/* Property Title & Type */}
                <motion.div
                  initial={{ opacity: 0, y: 20 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: 0.1 }}
                >
                  <h1 className="text-4xl md:text-5xl font-serif text-foreground mb-4">
                    {propertyData.title}
                  </h1>
                  <div className="flex flex-wrap items-center gap-4 text-sm md:text-base">
                    <span className="inline-block px-4 py-2 bg-secondary text-secondary-foreground rounded-full font-medium capitalize">
                      {propertyData.property_type?.replace(/_/g, " ")}
                    </span>
                    <span className="text-muted-foreground">
                      {propertyData.location_city}
                    </span>
                  </div>
                </motion.div>

                {/* Description */}
                <motion.div
                  initial={{ opacity: 0, y: 20 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: 0.2 }}
                >
                  <div className="space-y-4 mt-6">
                    <p className="text-base leading-relaxed text-foreground/90 line-clamp-3">
                      {propertyData.description}
                    </p>
                    <button
                      onClick={() => setIsDescriptionModalOpen(true)}
                      className="inline-flex items-center gap-2 text-accent hover:text-accent/80 transition-colors font-medium text-sm"
                    >
                      Read More →
                    </button>
                  </div>
                </motion.div>

                {/* Your Stay */}
                <motion.div
                  initial={{ opacity: 0, y: 20 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: 0.3 }}
                  className="mt-8"
                >
                  <PropertyYourStay
                    bedrooms={propertyData.bedrooms}
                    bathrooms={propertyData.bathrooms}
                    guests_max={propertyData.guests_max}
                    checkInTime={propertyData.check_in_time}
                    checkOutTime={propertyData.check_out_time}
                  />
                </motion.div>
              </div>

              {/* Dates Section */}
              <div id="dates">
                <PropertyDates
                  bookedDates={propertyData.booked_dates}
                  selectedDates={selectedDates}
                  onOpenCalendar={() => setIsCalendarModalOpen(true)}
                  maxGuests={propertyData.guests_max}
                />
              </div>

              {/* Rooms Section */}
              {(propertyData.bedrooms || propertyData.bathrooms) && (
                <div id="rooms">
                  <PropertyRooms propertyData={propertyData} />
                </div>
              )}

              {/* Highlights Section */}
              {propertyData.highlights &&
                propertyData.highlights.length > 0 && (
                  <div id="highlights">
                    <PropertyHighlights highlights={propertyData.highlights} />
                  </div>
                )}

              {/* Amenities Section */}
              {propertyData.amenities && propertyData.amenities.length > 0 && (
                <div id="amenities">
                  <PropertyAmenities
                    amenities={propertyData.amenities}
                    onViewAll={() => setIsAmenitiesModalOpen(true)}
                  />
                </div>
              )}

              {/* Custom Amenities */}
              {propertyData.custom_amenities &&
                propertyData.custom_amenities.length > 0 && (
                  <PropertyCustomAmenities
                    amenities={propertyData.custom_amenities}
                  />
                )}

              {/* Location Section */}
              <div id="location">
                <PropertyLocation
                  propertyData={propertyData}
                  onViewMore={() => setIsLocationModalOpen(true)}
                  onMapExpand={() => setIsLocationMapModalOpen(true)}
                />
              </div>

              {/* Videos */}
              {propertyData.extras?.video_url_1 ||
              propertyData.extras?.video_url_2 ? (
                <PropertyVideos
                  video1={propertyData.extras.video_url_1}
                  video2={propertyData.extras.video_url_2}
                  onVideoClick={(url, fileName) => {
                    setSelectedVideoUrl(url);
                    setSelectedVideoFileName(fileName);
                    setIsVideoModalOpen(true);
                  }}
                />
              ) : null}

              {/* Pricing Section */}
              <div id="pricing">
                <PropertyPricing
                  basePrice={propertyData.base_price}
                  currency={propertyData.currency}
                  weeklyDiscount={propertyData.weekly_discount}
                  monthlyDiscount={propertyData.monthly_discount}
                  selectedDates={selectedDates}
                  minimumStay={propertyData.minimum_stay || 1}
                />

                {/* Seasonal Pricing */}
                {propertyData.extras && (
                  <PropertySeasonalPricing
                    spring={propertyData.extras.seasonal_pricing_spring}
                    summer={propertyData.extras.seasonal_pricing_summer}
                    fall={propertyData.extras.seasonal_pricing_fall}
                    winter={propertyData.extras.seasonal_pricing_winter}
                  />
                )}
              </div>

              {/* House Rules Section */}
              {(propertyData.rules || propertyData.house_rules) && (
                <div id="rules">
                  <PropertyRules
                    propertyData={propertyData}
                    onViewAll={() => setIsRulesModalOpen(true)}
                  />
                </div>
              )}

              {/* Policies Section */}
              {propertyData.policies && (
                <div id="policies">
                  <PropertyPolicies
                    cancellation={propertyData.cancellation}
                    policies={propertyData.policies}
                    onViewAll={() => setIsPoliciesModalOpen(true)}
                  />
                </div>
              )}

              {/* Reviews Section */}
              {propertyData.reviews && (
                <div id="reviews">
                  <PropertyReviews
                    reviews={propertyData.reviews}
                    onViewAll={() => setIsReviewsModalOpen(true)}
                  />
                </div>
              )}

              {/* Similar Properties Section */}
              {relevantProperties.length > 0 && (
                <div id="similar">
                  <SimilarProperties
                    properties={relevantProperties}
                    onPropertyClick={(propertyId) => {
                      window.scrollTo(0, 0);
                      navigate(`/property/${propertyId}`);
                    }}
                  />
                </div>
              )}
            </div>

            {/* Booking Sidebar - Desktop */}
            <div className="hidden lg:block">
              <BookingSidebar
                property={propertyData}
                selectedDates={selectedDates}
                guestCount={guestCount}
                onDatesClick={() => setIsCalendarModalOpen(true)}
                onGuestChange={(action) => {
                  if (
                    action === "increase" &&
                    guestCount < (propertyData.guests_max || 16)
                  ) {
                    setGuestCount(guestCount + 1);
                  } else if (action === "decrease" && guestCount > 1) {
                    setGuestCount(guestCount - 1);
                  }
                }}
                onReserveClick={handleReserveClick}
                onSaveClick={handleSaveClick}
                isSaved={isSaved}
              />
            </div>
          </div>
        </div>

        {/* Booking Sidebar - Mobile */}
        <BookingSidebarMobile
          property={propertyData}
          selectedDates={selectedDates}
          guestCount={guestCount}
          onDatesClick={() => setIsCalendarModalOpen(true)}
          onGuestChange={(action) => {
            if (
              action === "increase" &&
              guestCount < (propertyData.guests_max || 16)
            ) {
              setGuestCount(guestCount + 1);
            } else if (action === "decrease" && guestCount > 1) {
              setGuestCount(guestCount - 1);
            }
          }}
          onReserveClick={handleReserveClick}
        />
      </main>

      {/* Modals */}
      <GalleryModal
        images={imageUrls}
        isOpen={isGalleryModalOpen}
        onClose={() => setIsGalleryModalOpen(false)}
        initialIndex={galleryIndex}
        title={propertyData.title}
      />
      <CalendarModal
        isOpen={isCalendarModalOpen}
        onClose={() => setIsCalendarModalOpen(false)}
        onSelectDates={(dates) => {
          setSelectedDates(dates);
          setIsCalendarModalOpen(false);
        }}
        selectedDates={selectedDates}
        bookedDates={propertyData.booked_dates || []}
      />

      {/* Additional Modals */}
      <AmenitiesModal
        isOpen={isAmenitiesModalOpen}
        onClose={() => setIsAmenitiesModalOpen(false)}
        amenities={propertyData?.amenities || []}
        customAmenities={propertyData?.custom_amenities || []}
      />

      <DescriptionModal
        isOpen={isDescriptionModalOpen}
        onClose={() => setIsDescriptionModalOpen(false)}
        description={propertyData?.description}
        title={propertyData?.title}
      />

      <LocationModal
        isOpen={isLocationModalOpen}
        onClose={() => setIsLocationModalOpen(false)}
        description={
          propertyData?.location_description ||
          `${propertyData?.location_city}, ${propertyData?.location_country}`
        }
        location={`${propertyData?.location_city}, ${propertyData?.location_country}`}
      />

      <RulesModal
        isOpen={isRulesModalOpen}
        onClose={() => setIsRulesModalOpen(false)}
        rules={propertyData?.rules || []}
      />

      <PoliciesModal
        isOpen={isPoliciesModalOpen}
        onClose={() => setIsPoliciesModalOpen(false)}
        policies={propertyData?.policies || {}}
        customPolicies={propertyData?.custom_policies || []}
      />

      <ReviewsModal
        isOpen={isReviewsModalOpen}
        onClose={() => setIsReviewsModalOpen(false)}
        reviews={propertyData?.reviews || []}
        averageRating={
          propertyData?.reviews && propertyData.reviews.length > 0
            ? propertyData.reviews.reduce(
                (sum, r) => sum + (r.rating || 0),
                0,
              ) / propertyData.reviews.length
            : 5
        }
      />

      <VideoModal
        isOpen={isVideoModalOpen}
        onClose={() => setIsVideoModalOpen(false)}
        videoUrl={selectedVideoUrl}
        videoFileName={selectedVideoFileName}
      />

      <LocationMapModal
        isOpen={isLocationMapModalOpen}
        onClose={() => setIsLocationMapModalOpen(false)}
        latitude={propertyData?.location_latitude}
        longitude={propertyData?.location_longitude}
        location={propertyData?.location_city}
      />

      <BookingModal
        isOpen={isBookingModalOpen}
        onClose={() => setIsBookingModalOpen(false)}
        property={propertyData}
        selectedDates={selectedDates}
        guestCount={guestCount}
      />

      {/* Wishlist Selection Modal */}
      <WishlistSelectionModal
        isOpen={showWishlistModal}
        onClose={() => setShowWishlistModal(false)}
        onSelect={handleWishlistSelect}
        propertyId={propertyData?.id}
      />

      <Footer />
    </>
  );
}

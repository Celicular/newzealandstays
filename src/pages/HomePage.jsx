import Navbar from "../components/Navbar";
import Hero from "../components/Hero";
import FeaturedStays from "../components/FeaturedStays";
import RegionalDestinations from "../components/RegionalDestinations";
import DealsOffers from "../components/DealsOffers";
import Experiences from "../components/Experiences";
import BrandStory from "../components/BrandStory";
import Testimonials from "../components/Testimonials";
import FinalCTA from "../components/FinalCTA";
import Footer from "../components/Footer";

export default function HomePage() {
  return (
    <div className="w-full min-h-screen bg-[var(--background)] text-[var(--foreground)]">
      <Navbar />
      <Hero />
      <FeaturedStays />
      <RegionalDestinations />
      <DealsOffers />
      <Experiences />
      <BrandStory />
      <Testimonials />
      <FinalCTA />
      <Footer />
    </div>
  );
}

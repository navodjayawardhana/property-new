"use client";

import { useEffect, useState } from "react";
import Navbar from "@/components/Navbar";
import SearchHero from "@/components/SearchHero";
import ExploreSection from "@/components/ExploreSection";
import NewsCard from "@/components/NewsCard";
import PropertyCard from "@/components/PropertyCard";
import PropertyCardSkeleton from "@/components/PropertyCardSkeleton";
import Footer from "@/components/Footer";
import {
  properties as propertiesApi,
  agentsApi,
  newsApi,
  type Property,
  type Agent,
  type NewsArticleApi,
} from "@/lib/api";
import { ChevronRight } from "lucide-react";
import Link from "next/link";
import Image from "next/image";

type HomeCounts = { buy: number; rent: number; sold: number; agents: number };

type Props = {
  initialLoaded?: boolean;
  initialBuyProps?: Property[];
  initialRentProps?: Property[];
  initialAgents?: Agent[];
  initialNews?: NewsArticleApi[];
  initialCounts?: HomeCounts;
};

export default function HomePageClient({
  initialLoaded = false,
  initialBuyProps = [],
  initialRentProps = [],
  initialAgents = [],
  initialNews = [],
  initialCounts,
}: Props) {
  const [buyProps, setBuyProps] = useState<Property[]>(initialBuyProps);
  const [rentProps, setRentProps] = useState<Property[]>(initialRentProps);
  const [featuredAgents, setFeaturedAgents] = useState<Agent[]>(initialAgents);
  const [latestNews, setLatestNews] = useState<NewsArticleApi[]>(initialNews);
  const [loading, setLoading] = useState(!initialLoaded);

  useEffect(() => {
    if (initialLoaded) return;
    Promise.all([
      propertiesApi.list({ listing_type: "buy", featured: true, per_page: 4 }),
      propertiesApi.list({ listing_type: "rent", per_page: 4 }),
      agentsApi.list({ page: 1 }),
      newsApi.list({ per_page: 4 }),
    ])
      .then(([buyRes, rentRes, agentsRes, newsRes]) => {
        setBuyProps(buyRes.data.slice(0, 4));
        setRentProps(rentRes.data.slice(0, 4));
        setFeaturedAgents(agentsRes.data.slice(0, 8));
        setLatestNews(newsRes.data.slice(0, 4));
      })
      .catch(console.error)
      .finally(() => setLoading(false));
  }, [initialLoaded]);

  return (
    <div className="min-h-screen bg-gray-50 flex flex-col">
      <Navbar />
      <div className="-mt-20">
        <SearchHero defaultTab="Buy" title="Property for Sale & Rent in Sri Lanka" />
      </div>

      <ExploreSection initialCounts={initialCounts} />

      {/* Featured for sale */}
      <section className="max-w-7xl mx-auto px-4 pt-6 pb-10 w-full">
        <div className="flex items-end justify-between mb-6">
          <div>
            <p className="text-xs font-bold text-[#16a34a] uppercase tracking-widest mb-1">Featured listings</p>
            <h2 className="text-2xl font-black text-gray-900">Properties for sale</h2>
          </div>
          <Link href="/buy" className="text-sm font-semibold text-[#16a34a] hover:underline flex items-center gap-1">
            View all properties for sale <ChevronRight size={14} aria-hidden="true" />
          </Link>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          {loading
            ? Array.from({ length: 4 }).map((_, i) => <PropertyCardSkeleton key={i} />)
            : buyProps.length === 0
              ? <p className="col-span-4 text-gray-500 text-center py-10">No properties listed yet.</p>
              : buyProps.map((p) => <PropertyCard key={p.id} property={p} />)
          }
        </div>
      </section>

      {/* Promo banner */}
      <div className="max-w-7xl mx-auto px-4 w-full pb-6">
        <div className="relative rounded-2xl overflow-hidden bg-[#052e16] px-8 py-8 flex flex-col md:flex-row items-center justify-between gap-6">
          <Image
            src="https://images.unsplash.com/photo-1560518883-ce09059eeffa?w=1200&q=80"
            alt="Home loan and property financing options in Sri Lanka"
            fill
            sizes="(max-width: 1280px) 100vw, 1280px"
            loading="lazy"
            className="object-cover opacity-10 pointer-events-none"
          />
          <div className="relative">
            <p className="text-white font-bold text-xs uppercase tracking-widest mb-1">Home loans</p>
            <h2 className="text-white font-black text-xl">Explore your home loan options</h2>
            <p className="text-gray-300 text-sm mt-1">Compare indicative home loan rates across Sri Lankan banks.</p>
          </div>

          <Link
            href="/home-loans"
            className="relative bg-[#16a34a] hover:bg-[#15803d] text-white font-bold px-6 py-3 rounded-xl transition-colors shrink-0 text-sm"
          >
            Compare loans
          </Link>
        </div>
      </div>

      {/* For rent */}
      <section className="max-w-7xl mx-auto px-4 pb-10 w-full">
        <div className="flex items-end justify-between mb-6">
          <div>
            <p className="text-xs font-bold text-[#16a34a] uppercase tracking-widest mb-1">Rentals</p>
            <h2 className="text-2xl font-black text-gray-900">Properties for rent</h2>
          </div>
          <Link href="/rent" className="text-sm font-semibold text-[#16a34a] hover:underline flex items-center gap-1">
            View all properties for rent <ChevronRight size={14} aria-hidden="true" />
          </Link>
        </div>
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
          {loading
            ? Array.from({ length: 4 }).map((_, i) => <PropertyCardSkeleton key={i} />)
            : rentProps.length === 0
              ? <p className="col-span-4 text-gray-500 text-center py-10">No rentals listed yet.</p>
              : rentProps.map((p) => <PropertyCard key={p.id} property={p} />)
          }
        </div>
      </section>

      {/* News */}
      {!loading && latestNews.length > 0 && (
        <section className="bg-white border-t border-gray-100">
          <div className="max-w-7xl mx-auto px-4 py-6 w-full">
            <div className="flex items-end justify-between mb-4">
              <div>
                <p className="text-xs font-bold text-[#16a34a] uppercase tracking-widest mb-1">Stay informed</p>
                <h2 className="text-2xl font-black text-gray-900">Latest property news</h2>
              </div>
              <Link href="/news" className="text-sm font-semibold text-[#16a34a] hover:underline flex items-center gap-1">
                All news <ChevronRight size={14} aria-hidden="true" />
              </Link>
            </div>
            <div className="grid grid-cols-2 md:grid-cols-4 gap-5">
              {latestNews.map((a) => <NewsCard key={a.id} article={a} />)}
            </div>
          </div>
        </section>
      )}

      {/* Real estate agents */}
      <section className="border-t border-gray-100 bg-gray-50 pt-8 pb-6">
        <div className="max-w-7xl mx-auto px-4 mb-6">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-xs font-bold text-[#16a34a] uppercase tracking-widest mb-1">Connect</p>
              <h2 className="text-2xl font-black text-gray-900">Find a real estate agent</h2>
            </div>
            <Link href="/agents"
              className="flex items-center gap-1.5 text-sm border border-gray-300 rounded-full px-4 py-2 text-gray-700 hover:border-[#16a34a] hover:text-[#16a34a] transition-colors font-medium bg-white">
              View all agents <ChevronRight size={14} aria-hidden="true" />
            </Link>
          </div>
        </div>

        <div className="max-w-7xl mx-auto px-4">
          {loading ? (
            <div className="flex gap-3 overflow-x-auto scrollbar-hide py-2">
              {Array.from({ length: 6 }).map((_, i) => (
                <div key={i} className="shrink-0 w-40 border border-gray-200 rounded-xl px-4 py-4 bg-white animate-pulse">
                  <div className="w-20 h-20 rounded-full bg-gray-200 mx-auto mb-3" />
                  <div className="h-3 bg-gray-200 rounded w-3/4 mx-auto mb-1.5" />
                  <div className="h-2.5 bg-gray-100 rounded w-1/2 mx-auto" />
                </div>
              ))}
            </div>
          ) : featuredAgents.length === 0 ? (
            <div className="text-center py-8 text-gray-500 text-sm">
              No agents registered yet.{" "}
              <Link href="/join" className="text-[#16a34a] font-semibold hover:underline">Join as an agent</Link>
            </div>
          ) : (
            <div className="overflow-x-auto scrollbar-hide py-2">
              <div className="flex items-stretch gap-3">
                {featuredAgents.map((agent) => (
                  <Link key={agent.id} href={`/agents/${agent.slug || agent.id}`}
                    className="shrink-0 flex flex-col items-center gap-3 w-40 border border-gray-200 rounded-xl px-4 py-4 cursor-pointer group hover:border-[#16a34a] hover:shadow-md transition-all bg-white">
                    <div className="relative">
                      <div className="w-20 h-20 rounded-full overflow-hidden bg-[#16a34a] flex items-center justify-center group-hover:ring-2 group-hover:ring-[#16a34a] group-hover:ring-offset-2 transition-all">
                        {agent.avatar ? (
                          <img src={agent.avatar} alt={agent.name} width={80} height={80} loading="lazy" className="w-full h-full object-cover" />
                        ) : (
                          <span className="text-white text-2xl font-black">{agent.name.charAt(0).toUpperCase()}</span>
                        )}
                      </div>
                      <div className="absolute bottom-1 right-1 w-3.5 h-3.5 bg-green-400 rounded-full border-2 border-white" />
                    </div>
                    <div className="text-center">
                      <p className="text-sm font-semibold text-gray-900 leading-snug">{agent.name}</p>
                      <p className="text-xs text-[#16a34a] font-medium mt-0.5">Real Estate Agent</p>
                      {(agent.suburb || agent.state) && (
                        <p className="text-xs text-gray-500 mt-0.5">
                          {[agent.suburb, agent.state].filter(Boolean).join(", ")}
                        </p>
                      )}
                    </div>
                  </Link>
                ))}
                <div className="shrink-0 flex items-center justify-center w-12">
                  <Link href="/agents"
                    aria-label="Browse all real estate agents"
                    className="w-10 h-10 rounded-full border border-gray-300 flex items-center justify-center text-gray-600 hover:border-[#16a34a] hover:text-[#16a34a] transition-colors bg-white shadow-sm">
                    <ChevronRight size={18} aria-hidden="true" />
                  </Link>
                </div>
              </div>
            </div>
          )}
        </div>
      </section>

      {/* Sri Lanka Real Estate Overview */}
      <section className="border-t border-gray-100 bg-white py-12">
        <div className="max-w-7xl mx-auto px-4 w-full">
          <div className="max-w-3xl mb-8">
            <p className="text-xs font-bold text-[#16a34a] uppercase tracking-widest mb-1">
              Sri Lanka Real Estate Marketplace
            </p>
            <h2 className="text-2xl font-black text-gray-900">
              Buy, Rent &amp; Invest in Property Across Sri Lanka
            </h2>
            <p className="text-sm text-gray-600 mt-3 leading-relaxed">
              Greenbricks connects property buyers, tenants, landlords, sellers, and real estate agents across all 25 districts of Sri Lanka. Whether you are searching for family houses for sale in Colombo, modern apartments for rent in Gampaha, hill-country homes in Kandy, or coastal land and villas in Galle, you can compare verified listings, explore neighbourhood guides, and contact local property professionals directly.
            </p>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div className="border border-gray-200 rounded-xl p-6 bg-gray-50/50">
              <h3 className="text-base font-bold text-gray-900 mb-2">
                Houses, Apartments &amp; Land for Sale
              </h3>
              <p className="text-sm text-gray-600 leading-relaxed mb-3">
                Browse residential properties, luxury villas, brand-new apartment developments, and residential or agricultural land for sale in Sri Lanka. Filter listings by district, price in LKR, bedrooms, and land size to find the right home or long-term real estate investment.
              </p>
              <div className="flex flex-wrap gap-3 text-xs font-semibold text-[#16a34a]">
                <Link href="/buy" className="hover:underline">All properties for sale</Link>
                <Link href="/buy/colombo" className="hover:underline">Colombo sales</Link>
                <Link href="/new-homes" className="hover:underline">New homes</Link>
              </div>
            </div>

            <div className="border border-gray-200 rounded-xl p-6 bg-gray-50/50">
              <h3 className="text-base font-bold text-gray-900 mb-2">
                Houses, Annexes &amp; Commercial Rentals
              </h3>
              <p className="text-sm text-gray-600 leading-relaxed mb-3">
                Find houses for rent, furnished apartments, annexes, office spaces, and retail premises across Western, Central, Southern, and other provinces. Compare monthly rentals and send direct property enquiries to landlords and agencies without middleman delays.
              </p>
              <div className="flex flex-wrap gap-3 text-xs font-semibold text-[#16a34a]">
                <Link href="/rent" className="hover:underline">All rentals</Link>
                <Link href="/rent/colombo" className="hover:underline">Colombo rentals</Link>
                <Link href="/commercial" className="hover:underline">Commercial property</Link>
              </div>
            </div>

            <div className="border border-gray-200 rounded-xl p-6 bg-gray-50/50">
              <h3 className="text-base font-bold text-gray-900 mb-2">
                Real Estate Agents &amp; Home Loan Tools
              </h3>
              <p className="text-sm text-gray-600 leading-relaxed mb-3">
                Work with local real estate agents in Sri Lanka who know district pricing, legal documentation, and neighbourhood demand. Plan your budget with our Sri Lanka mortgage calculator, compare indicative bank housing loan rates, and stay updated with local property news.
              </p>
              <div className="flex flex-wrap gap-3 text-xs font-semibold text-[#16a34a]">
                <Link href="/agents" className="hover:underline">Real estate agents</Link>
                <Link href="/home-loans" className="hover:underline">Home loan rates</Link>
                <Link href="/tools/mortgage-calculator" className="hover:underline">Mortgage calculator</Link>
              </div>
            </div>
          </div>
        </div>
      </section>

      <Footer />
    </div>
  );
}

<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\Category;
use App\Models\Event;
use App\Models\Review;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::all();
        $venues = Venue::all();
        $artists = Artist::all();

        $now = now();
        $bookingCutoff = $now->copy()->addDay();
        $saleStatus = (string) $request->get('sale_status', '');

        $query = Event::with(['category', 'venue', 'artist', 'ticketTypes'])
            ->where('status', 'approved')
            ->where('event_date', '>', $now)
            ->orderBy('event_date', 'asc');

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('venue')) {
            $query->where('venue_id', $request->venue);
        }

        if ($request->filled('artist')) {
            $query->where('artist_id', $request->artist);
        }

        if ($request->filled('search')) {
            $keyword = '%'.$request->search.'%';
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', $keyword)
                    ->orWhere('description', 'like', $keyword)
                    ->orWhereHas('artist', function ($artistQuery) use ($keyword) {
                        $artistQuery->where('name', 'like', $keyword);
                    });
            });
        }

        if ($saleStatus === 'open') {
            $query->where('event_date', '>', $bookingCutoff)
                ->where('is_under_maintenance', false);
        } elseif ($saleStatus === 'closed') {
            $query->where('event_date', '<=', $bookingCutoff)
                ->where('is_under_maintenance', false);
        } else {
            $saleStatus = '';
        }

        $events = $query->paginate(12)->withQueryString();

        // Eligible events pool for featured hero banner
        $eligibleFeaturedBase = Event::with(['venue', 'artist'])
            ->where('status', 'approved')
            ->where('event_date', '>=', now());

        $featuredEvent = (clone $eligibleFeaturedBase)
            ->where('is_featured', true)
            ->first();

        if (! $featuredEvent) {
            $eligibleIds = (clone $eligibleFeaturedBase)->pluck('id');
            if ($eligibleIds->isNotEmpty()) {
                $featuredEvent = (clone $eligibleFeaturedBase)->find($eligibleIds->random());
            }
        }

        $featureableEvents = (Auth::check() && Auth::user()->isAdmin())
            ? (clone $eligibleFeaturedBase)->orderBy('event_date', 'asc')->get(['id', 'title', 'event_date', 'is_featured'])
            : collect();

        // Platform-wide rating statistics
        $averageRating = Review::avg('rating');
        $totalReviews = Review::count();
        $averageRatingFormatted = $averageRating ? number_format($averageRating, 1) : '5.0';

        $featuredReviews = Review::with(['user', 'order.event'])
            ->whereNotNull('comment')
            ->latest()
            ->take(3)
            ->get();

        return view('home', compact(
            'events',
            'categories',
            'venues',
            'artists',
            'saleStatus',
            'featuredEvent',
            'featureableEvents',
            'averageRatingFormatted',
            'totalReviews',
            'featuredReviews'
        ));
    }
}

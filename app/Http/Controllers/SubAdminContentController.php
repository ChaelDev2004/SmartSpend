<?php

    namespace App\Http\Controllers;

    use App\Models\Content;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Storage;

    class SubAdminContentController extends Controller
    {
        public function index()
        {
            $contents = Content::where('created_by', Auth::id())->latest()->get();
            return view('subadmin.content.index', compact('contents'));
        }

        public function create()
        {
            $types = [
                'text' => 'Text Content',
                'image' => 'Image',
                'video' => 'Video',
                'pdf' => 'PDF Document',
            ];

            return view('subadmin.content.create', compact('types'));
        }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
            'file' => 'nullable|file|max:10240', // 10MB max
            'video_url' => 'nullable|url|required_if:type,video', // Required if type is video
        ]);

        try {
            // Handle file upload
            $filePath = null;
            $fileType = null;

            if ($request->hasFile('file')) {
                $file = $request->file('file');

                // For videos, store in videos subdirectory
                if ($request->type === 'video') {
                    $filePath = $file->store('contents/videos', 'public');
                } else {
                    $filePath = $file->store('contents', 'public');
                }

                $fileType = $file->getClientOriginalExtension();
            }

            // For video type, store the URL if provided
            $videoUrl = null;
            if ($request->type === 'video' && $request->filled('video_url')) {
                $videoUrl = $request->video_url;
            }

            // Create content
            $content = Content::create([
                'title' => $validated['title'],
                'body' => $validated['body'],
                'type' => $validated['type'],
                'category' => $validated['category'] ?? 'general',
                'created_by' => Auth::id(),
                'status' => 'pending',
                'file_path' => $filePath,
                'file_type' => $fileType,
                'video_url' => $videoUrl, // You'll need to add this column to your database
                'view_count' => 0,
            ]);

            return redirect()->route('subadmin.content.index')
                ->with('success', 'Content submitted successfully for approval.');

        } catch (\Exception $e) {
            \Log::error('Content creation failed: ' . $e->getMessage());
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Failed to create content. Please try again.');
        }
    }
        public function show(Content $content)
        {
            if ($content->created_by != Auth::id()) {
                abort(403, 'Unauthorized action.');
            }

            return view('subadmin.content.show', compact('content'));
        }

        public function edit(Content $content)
        {
            if ($content->created_by != Auth::id()) {
                abort(403, 'Unauthorized action.');
            }

            if (!in_array($content->status, ['pending', 'rejected'])) {
                return redirect()->route('subadmin.content.index')
                    ->with('error', 'Cannot edit approved content.');
            }

            $types = [
                'text' => 'Text Content',
                'image' => 'Image',
                'video' => 'Video',
                'pdf' => 'PDF Document',
            ];

            return view('subadmin.content.edit', compact('content', 'types'));
        }

        public function update(Request $request, Content $content)
        {
            if ($content->created_by != Auth::id()) {
                abort(403, 'Unauthorized action.');
            }

            if (!in_array($content->status, ['pending', 'rejected'])) {
                return redirect()->route('subadmin.content.index')
                    ->with('error', 'Cannot update approved content.');
            }

            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'body' => 'required|string',
                'type' => 'required|in:text,image,video,pdf',
                'category' => 'nullable|string|max:255',
                'file' => 'nullable|file|mimes:jpeg,png,jpg,gif,pdf,doc,docx,txt|max:10240',
            ]);

            try {
                // Handle file upload
                if ($request->hasFile('file')) {
                    // Delete old file
                    if ($content->file_path && Storage::disk('public')->exists($content->file_path)) {
                        Storage::disk('public')->delete($content->file_path);
                    }

                    $file = $request->file('file');
                    $validated['file_path'] = $file->store('contents', 'public');
                    $validated['file_type'] = $file->getClientOriginalExtension();
                }

                $validated['category'] = $validated['category'] ?? 'general';

                $content->update($validated);

                return redirect()->route('subadmin.content.index')
                    ->with('success', 'Content updated successfully.');

            } catch (\Exception $e) {
                \Log::error('Content update failed: ' . $e->getMessage());
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', 'Failed to update content.');
            }
        }

        public function destroy(Content $content)
        {
            if ($content->created_by != Auth::id()) {
                abort(403, 'Unauthorized action.');
            }

            // Delete file if exists
            if ($content->file_path && Storage::disk('public')->exists($content->file_path)) {
                Storage::disk('public')->delete($content->file_path);
            }

            $content->delete();

            return redirect()->route('subadmin.content.index')
                ->with('success', 'Content deleted successfully.');
        }
    }

<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use DOMDocument;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use OpenAI;

class OpenAIController extends Controller
{
    public function get_chatbot(Request $request) {
        return Inertia::render('Chatbot')->with('showFooter', false);
    }

    public function generate_reply(Request $request)
    {
        $validated = $request->validate([
            'messages' => ['required', 'array', 'min:1'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string'],
        ]);

        $messages = array_map(
            static fn (array $message): array => [
                'role' => $message['role'],
                'content' => $message['content'],
            ],
            $validated['messages'],
        );

        try {
            $system_prompt = File::get(resource_path('chatbot-agent-prompt.txt'));
            $reply = $this->message_preparation($messages, $system_prompt);
        } catch (Exception $e) {
            report($e);

            return response()->json([
                'error' => 'Chatbot feature temporarily unavailable. Please try again soon',
            ], 500);
        }
        
        return response()->json([
            'reply' => $reply,
            'source' => 'agent',
        ]);
    }

    public function generate_summary(Request $request, string $id)
    {
        if (!$id || !$request->preference) {
            return back()->with('errors', 'Action aborted');
        }
        $data = $this->summary_data_query($id);

        $summary_prompt = match ($request->preference) {
            '1' => "Summarize these in general : ",
            '2' => "Summarize these abstractively (in general concept):",
            '3' => "Summarize these extractively (extract main point):",
        };
        $input = "$summary_prompt\n{$data['data']}\n{$data['ext_content']}";

        try {
            $system_prompt = File::get(resource_path('summary-agent-prompt.txt'));
            $summary = $this->message_preparation([
                ['role' => 'user', 'content' => $input],
            ], $system_prompt);
        } catch (Exception $e) {
            report($e);

            return response()->json([
                'error' => 'Summarization feature temporarily unavailable. Please try again soon',
            ], 500);
        }

        return response()->json([
            'summary' => $summary
        ]);
    }

    private function message_preparation(array $messages, ?string $system_prompt = null): string
    {
        if ($system_prompt !== null) {
            array_unshift($messages, [
                'role' => 'system',
                'content' => $system_prompt,
            ]);
        }

        $client = OpenAI::client(env('OPENAI_API_KEY'));
        $response = $client->chat()->create([
            'model' => 'gpt-4o',
            'messages' => $messages,
            'temperature' => 0.5,
            'max_tokens' => 1000,
        ]);

        $content = $response['choices'][0]['message']['content'] ?? null;
        if (!is_string($content)) {
            throw new \UnexpectedValueException('OpenAI returned no text content.');
        }

        return $content;
    }

    private function summary_data_query(string $id)
    {
        try {
            $post = Post::leftJoin("users", "users.user_id", "post.user_id")
                ->select("post.*", "users.username")
                ->groupBy("post.post_id", "users.username")
                ->where('post.post_id', $id)
                ->first();
        } catch (Exception $e) {
            return abort(500);
        }

        if (!$post) {
            return abort(404);
        }

        try {
            $comments = Comment::leftJoin("users", "users.user_id", "comment.user_id")
                ->select("comment.*", "users.username")
                ->groupBy("comment.comment_id", "users.username")
                ->orderBy("comment.created_at", "asc")
                ->where('comment.post_id', $id)
                ->get();
        } catch (Exception $e) {
            return abort(500);
        }

        return $this->summary_data_format($post, $comments);
    }

    private function summary_data_format($post, $comments)
    {
        // restructure it in a readable way
        $post_restruct = "{$post->username} ({$post->created_at}):<br> {$post->description}";

        // restructure for each comment too
        $comment_restruct = "";
        if ($comments->count() > 0) {
            foreach ($comments as $comment) {
                $comment_restruct .= "{$comment->username} ({$comment->created_at}):<br> {$comment->description}";
            }
        }

        $data = $post_restruct . "\n\n" . $comment_restruct;

        // Extract links from prepared summary data
        preg_match_all('/https?:\/\/\S+/', $data, $matches); // Runs through restructured post and comments together
        $links = $matches[0] ?? [];

        // Used to clean each article
        $ext_content = "";
        foreach ($links as $link) {
            $content = $this->summary_clean_article($link);
            if ($content) {
                $ext_content .= "\n\nReferenced Article Content from $link:\n" . $content;
            }
        }

        return [
            'data' => $data,
            'ext_content' => $ext_content
        ];
    }

    private function summary_clean_article($link) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $link);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        curl_setopt($ch, CURLOPT_REFERER, "https://www.google.com/");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language: en-US,en;q=0.9',
            'Connection: keep-alive',
        ]);

        $html = curl_exec($ch);
        curl_close($ch);

        if (!$html)
            return null;

        libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $doc->loadHTML($html);
        libxml_clear_errors();

        $tagsToTry = ['article', 'main', 'body'];
        $textContent = '';

        foreach ($tagsToTry as $tag) {
            $elements = $doc->getElementsByTagName($tag);
            if ($elements->length > 0) {
                $textContent = $elements->item(0)->textContent;
                break;
            }
        }

        $textContent = preg_replace('/\s+/', ' ', $textContent);
        return trim($textContent);
    }
}
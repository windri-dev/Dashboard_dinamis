<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\DatabaseConnection;
use Exception;
use Illuminate\Http\Request;

class DatabaseConnectionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $connections = DatabaseConnection::all();

        return view('settings.database.index', compact('connections'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('settings.database.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'driver' => 'required|string|in:mysql,pgsql,sqlsrv',
            'host' => 'required|string|max:255',
            'port' => 'required|string|max:10',
            'database' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        DatabaseConnection::create($validated);

        return redirect()->route('settings.database-connections.index')
            ->with('success', 'Koneksi database berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DatabaseConnection $connection)
    {
        $databaseConnection = $connection;

        return view('settings.database.edit', compact('databaseConnection'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DatabaseConnection $connection)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'driver' => 'required|string|in:mysql,pgsql,sqlsrv',
            'host' => 'required|string|max:255',
            'port' => 'required|string|max:10',
            'database' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $connection->update($validated);

        return redirect()->route('settings.database-connections.index')
            ->with('success', 'Koneksi database berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DatabaseConnection $connection)
    {
        if ($connection->dynamicTables()->exists()) {
            return redirect()->route('settings.database-connections.index')
                ->with('error', 'Tidak dapat menghapus koneksi yang masih digunakan oleh tabel dinamis.');
        }

        $connection->delete();

        return redirect()->route('settings.database-connections.index')
            ->with('success', 'Koneksi database berhasil dihapus.');
    }

    /**
     * Test the database connection.
     */
    public function test(DatabaseConnection $connection)
    {
        try {
            $connName = $connection->setAsActive();
            \Illuminate\Support\Facades\DB::connection($connName)->getPdo();

            return response()->json(['success' => true, 'message' => 'Koneksi Berhasil!']);
        } catch (Exception $e) {
            $message = $e->getMessage();
            $tip = '';

            if (str_contains($message, '1130')) {
                $tip = '<br><br><strong>Tips:</strong> MariaDB di server target menolak IP Anda. Buka aaPanel server target, menu Database, ubah Permission menjadi <b>Everyone</b>.';
            } elseif (str_contains($message, '1045')) {
                $tip = '<br><br><strong>Tips:</strong> Username atau Password database salah.';
            } elseif (str_contains($message, '2002')) {
                $tip = '<br><br><strong>Tips:</strong> Server target tidak merespon. Pastikan Port 3306 sudah dibuka di menu Security/Firewall aaPanel.';
            }

            return response()->json([
                'success' => false,
                'message' => 'Gagal: ' . $message . $tip,
            ]);
        }
    }

    /**
     * Test the database connection directly without saving.
     */
    public function testDirect(Request $request)
    {
        try {
            $driver = $request->get('driver', 'mysql');
            $template = config("database.connections.{$driver}") ?? config('database.connections.mysql') ?? [];

            $config = array_merge($template, [
                'driver' => $driver,
                'host' => $request->get('host'),
                'port' => $request->get('port'),
                'database' => $request->get('database'),
                'username' => $request->get('username'),
                'password' => $request->get('password'),
                'unix_socket' => null,
                'url' => null,
            ]);

            $connName = 'dynamic_test_' . uniqid();
            config(['database.connections.' . $connName => $config]);

            \Illuminate\Support\Facades\DB::purge($connName);
            \Illuminate\Support\Facades\DB::connection($connName)->getPdo();

            return response()->json(['success' => true, 'message' => 'Koneksi Berhasil!']);
        } catch (Exception $e) {
            $message = $e->getMessage();
            $tip = '';

            if (str_contains($message, '1130')) {
                $tip = '<br><br><strong>Tips:</strong> MariaDB di server target menolak IP Anda. Buka aaPanel server target, menu Database, ubah Permission menjadi <b>Everyone</b>.';
            } elseif (str_contains($message, '1045')) {
                $tip = '<br><br><strong>Tips:</strong> Username atau Password database salah.';
            } elseif (str_contains($message, '2002')) {
                $tip = '<br><br><strong>Tips:</strong> Server target tidak merespon. Pastikan Port 3306 sudah dibuka di menu Security/Firewall aaPanel.';
            }

            return response()->json([
                'success' => false,
                'message' => 'Gagal: ' . $message . $tip,
            ]);
        }
    }
}

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>CIT-U Office Local Directory</title>

  <script crossorigin src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
  <script crossorigin src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
  <script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
  <div id="root"></div>

  <script type="text/babel">
    const { useEffect, useMemo, useState } = React;

    // Same UI as client provided; storage layer replaced with api.php + localStorage for recent searches.
    const API_URL = 'api.php';
    const RECENT_KEY = 'recent-searches';

    const Icon = ({ name, className }) => {
      // Minimal inline SVGs (keeps UI layout identical; icon shapes may vary slightly from lucide-react)
      const common = { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2, strokeLinecap: 'round', strokeLinejoin: 'round' };
      const paths = {
        Search: (<><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></>),
        Plus: (<><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></>),
        Trash2: (<><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4h6v2"></path></>),
        Phone: (<><path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.86 19.86 0 0 1 3 5.18 2 2 0 0 1 5 3h3a2 2 0 0 1 2 1.72c.12.86.32 1.7.59 2.5a2 2 0 0 1-.45 2.11L9 10.91a16 16 0 0 0 4.09 4.09l1.58-1.14a2 2 0 0 1 2.11-.45c.8.27 1.64.47 2.5.59A2 2 0 0 1 22 16.92z"></path></>),
        Building2: (<><path d="M6 22V3h12v19"></path><path d="M6 8h12"></path><path d="M9 12h6"></path><path d="M9 16h6"></path></>),
        X: (<><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></>),
        Edit2: (<><path d="M17 3a2.83 2.83 0 0 1 4 4L7 21H3v-4L17 3z"></path></>),
        List: (<><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><circle cx="4" cy="6" r="1"></circle><circle cx="4" cy="12" r="1"></circle><circle cx="4" cy="18" r="1"></circle></>),
      };
      return (
        <svg {...common} className={className} aria-hidden="true">
          {paths[name] || null}
        </svg>
      );
    };

    function OfficeDirectory() {
      const [offices, setOffices] = useState([]);
      const [searchQuery, setSearchQuery] = useState('');
      const [recentSearches, setRecentSearches] = useState([]);
      const [showAddModal, setShowAddModal] = useState(false);
      const [showEditModal, setShowEditModal] = useState(false);
      const [showAllModal, setShowAllModal] = useState(false);
      const [newOffice, setNewOffice] = useState({ name: '', number: '', contact: '' });
      const [editingOffice, setEditingOffice] = useState(null);
      const [loading, setLoading] = useState(true);
      const [isSearchFocused, setIsSearchFocused] = useState(false);

      useEffect(() => {
        loadData();
      }, []);

      const loadData = async () => {
        try {
          const response = await fetch(API_URL);
          const data = await response.json();
          setOffices(Array.isArray(data) ? data : []);

          const recentRaw = localStorage.getItem(RECENT_KEY);
          if (recentRaw) setRecentSearches(JSON.parse(recentRaw) || []);
        } catch (error) {
          console.error('Failed to load:', error);
        } finally {
          setLoading(false);
        }
      };

      const saveRecentSearches = async (searches) => {
        try {
          localStorage.setItem(RECENT_KEY, JSON.stringify(searches));
          setRecentSearches(searches);
        } catch (error) {
          console.error('Failed to save recent searches:', error);
        }
      };

      const addToRecent = async (office) => {
        const updated = [office, ...recentSearches.filter(r => String(r.id) !== String(office.id))].slice(0, 5);
        await saveRecentSearches(updated);
      };

      const addOffice = async () => {
        if (!newOffice.name.trim() || !newOffice.number.trim()) {
          alert('Please fill in office name and phone number');
          return;
        }

        try {
          const response = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              name: newOffice.name.trim(),
              number: newOffice.number.trim(),
              contact: newOffice.contact.trim(),
            }),
          });

          if (!response.ok) {
            const err = await response.json().catch(() => ({}));
            alert(err.error || 'Failed to add office');
            return;
          }

          await loadData();
          setNewOffice({ name: '', number: '', contact: '' });
          setShowAddModal(false);
        } catch (error) {
          console.error('Save failed', error);
          alert('Failed to save directory');
        }
      };

      const deleteOffice = async (id) => {
        if (confirm('Are you sure you want to delete this office?')) {
          try {
            const resp = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
            if (!resp.ok) {
              const err = await resp.json().catch(() => ({}));
              alert(err.error || 'Delete failed');
              return;
            }

            await loadData();
            const updatedRecent = recentSearches.filter(r => String(r.id) !== String(id));
            await saveRecentSearches(updatedRecent);
          } catch (error) {
            console.error('Delete failed', error);
            alert('Delete failed');
          }
        }
      };

      const startEdit = (office) => {
        setEditingOffice({ ...office });
        setShowEditModal(true);
      };

      const saveEdit = async () => {
        if (!editingOffice?.name?.trim() || !editingOffice?.number?.trim()) {
          alert('Please fill in office name and phone number');
          return;
        }

        try {
          const resp = await fetch(API_URL, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              id: editingOffice.id,
              name: editingOffice.name.trim(),
              number: editingOffice.number.trim(),
              contact: (editingOffice.contact || '').trim(),
            }),
          });

          if (!resp.ok) {
            const err = await resp.json().catch(() => ({}));
            alert(err.error || 'Failed to update office');
            return;
          }

          await loadData();

          const updatedRecent = recentSearches.map(r =>
            String(r.id) === String(editingOffice.id) ? editingOffice : r
          );
          await saveRecentSearches(updatedRecent);

          setShowEditModal(false);
          setEditingOffice(null);
        } catch (e) {
          console.error('Failed to update', e);
          alert('Failed to update office');
        }
      };

      const filteredOffices = useMemo(() => {
        return offices.filter(office =>
          (office.name || '').toLowerCase().includes(searchQuery.toLowerCase()) ||
          ((office.contact || '').toLowerCase().includes(searchQuery.toLowerCase()))
        );
      }, [offices, searchQuery]);

      const featuredOffice = useMemo(() => {
        if (filteredOffices.length > 0) return filteredOffices[0];
        if (recentSearches.length > 0) return recentSearches[0];
        return offices[0] || null;
      }, [filteredOffices, recentSearches, offices]);

      const handleOfficeClick = (office) => {
        addToRecent(office);
      };

      if (loading) {
        return (
          <div className="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 flex items-center justify-center">
            <div className="text-slate-600">Loading directory...</div>
          </div>
        );
      }

      return (
        <div
          className="min-h-screen p-4 sm:p-6 relative overflow-hidden"
          style={{
            backgroundImage: `
              radial-gradient(circle at 20% 30%, rgba(239,68,68,0.4), transparent 40%),
              radial-gradient(circle at 80% 20%, rgba(251,146,60,0.3), transparent 35%),
              radial-gradient(circle at 50% 80%, rgba(234,179,8,0.3), transparent 40%),
              linear-gradient(135deg, #dc2626 0%, #ea580c 50%, #f59e0b 100%)
            `
          }}
        >
          {/* Animated background orbs */}
          <div className="absolute inset-0 pointer-events-none overflow-hidden">
            <div className="absolute -left-20 top-20 w-96 h-96 bg-red-400/20 blur-3xl rounded-full animate-pulse"></div>
            <div className="absolute right-10 top-40 w-80 h-80 bg-yellow-300/20 blur-3xl rounded-full animate-pulse" style={{ animationDelay: '1s' }}></div>
            <div className="absolute left-1/2 bottom-20 w-72 h-72 bg-orange-400/20 blur-3xl rounded-full animate-pulse" style={{ animationDelay: '2s' }}></div>
          </div>

          <div className="max-w-6xl mx-auto relative">
            {/* Header with Pokédex branding */}
            <div className="mb-8">
              <div className="inline-flex items-center gap-3 px-5 py-2.5 bg-gradient-to-r from-red-600 to-red-700 border-2 border-yellow-400 rounded-full shadow-xl backdrop-blur">
                <div className="relative">
                  <div className="w-4 h-4 bg-yellow-400 rounded-full shadow-[0_0_20px_rgba(250,204,21,0.8)] animate-pulse"></div>
                  <div className="absolute inset-0 w-4 h-4 bg-yellow-300 rounded-full animate-ping"></div>
                </div>
                <span className="text-sm font-black tracking-widest text-yellow-100 uppercase">Pokédex Active</span>
              </div>
              <h1 className="text-5xl sm:text-6xl font-black text-white mt-5 drop-shadow-[0_8px_32px_rgba(0,0,0,0.4)] leading-tight">
                CIT-U Office Local Directory Dex
              </h1>
              <p className="text-yellow-100 mt-3 text-xl font-semibold drop-shadow-lg">Gotta call 'em all! Search and capture office contacts.</p>
            </div>

            {/* Main Pokédex Interface */}
            <div className="relative">
              <div className="absolute -inset-1 bg-gradient-to-br from-red-700 via-red-600 to-red-800 rounded-3xl blur opacity-75"></div>
              <div className="relative bg-gradient-to-br from-red-600 to-red-700 border-4 border-red-900 rounded-3xl shadow-2xl overflow-hidden">
                <div className="h-3 bg-gradient-to-r from-red-800 via-red-700 to-red-800"></div>

                <div className="p-6 sm:p-8">
                  {/* Pokédex LEDs */}
                  <div className="flex items-center gap-4 mb-6">
                    <div className="relative">
                      <div className="w-16 h-16 rounded-full bg-gradient-to-br from-blue-300 to-blue-500 border-4 border-white shadow-[0_0_30px_rgba(59,130,246,0.6)]"></div>
                      <div className="absolute inset-3 bg-gradient-to-br from-blue-100 to-transparent rounded-full"></div>
                    </div>
                    <div className="flex gap-2">
                      <div className="w-5 h-5 rounded-full bg-gradient-to-br from-red-400 to-red-600 border-2 border-red-800 shadow-lg"></div>
                      <div className="w-5 h-5 rounded-full bg-gradient-to-br from-yellow-300 to-yellow-500 border-2 border-yellow-700 shadow-lg"></div>
                      <div className="w-5 h-5 rounded-full bg-gradient-to-br from-green-400 to-green-600 border-2 border-green-800 shadow-lg"></div>
                    </div>
                  </div>

                  {/* Screen area */}
                  <div className="bg-gradient-to-br from-slate-800 to-slate-900 rounded-2xl p-1 shadow-inner border-2 border-slate-950">
                    <div className="bg-gradient-to-br from-emerald-100 to-teal-50 rounded-xl p-5 min-h-[200px]">
                      {/* Search input */}
                      <div className="relative mb-4">
                        <Icon name="Search" className="absolute left-4 top-1/2 transform -translate-y-1/2 text-slate-600 w-5 h-5" />
                        <input
                          type="text"
                          placeholder="Search Office Name or Contact..."
                          value={searchQuery}
                          onChange={(e) => setSearchQuery(e.target.value)}
                          onFocus={() => setIsSearchFocused(true)}
                          onBlur={() => setTimeout(() => setIsSearchFocused(false), 200)}
                          className="w-full pl-12 pr-4 py-3.5 bg-white border-3 border-slate-300 rounded-xl text-slate-800 placeholder:text-slate-500 focus:outline-none focus:ring-4 focus:ring-yellow-400 focus:border-yellow-400 transition-all font-semibold shadow-md"
                        />
                      </div>

                      {/* Pokédex card display */}
                      {isSearchFocused && featuredOffice && (
                        <div className="relative mb-4">
                          <div className="absolute -inset-1 bg-gradient-to-r from-yellow-400 via-orange-400 to-red-400 opacity-75 blur-lg rounded-2xl"></div>
                          <div className="relative bg-gradient-to-br from-yellow-50 to-orange-50 border-4 border-orange-400 rounded-2xl p-6 shadow-2xl">
                            <div className="flex items-start gap-5">
                              <div className="relative flex-shrink-0">
                                <div className="w-24 h-24 rounded-2xl bg-gradient-to-br from-red-500 via-orange-500 to-yellow-500 flex items-center justify-center shadow-xl border-4 border-white">
                                  <span className="text-5xl font-black text-white drop-shadow-lg">
                                    {featuredOffice.name?.[0]?.toUpperCase() || 'O'}
                                  </span>
                                </div>
                                <div className="absolute -top-2 -right-2 w-8 h-8 bg-yellow-400 rounded-full border-3 border-white shadow-lg flex items-center justify-center">
                                  <Icon name="Zap" className="w-4 h-4 text-orange-700" />
                                </div>
                              </div>

                              <div className="flex-1">
                                <div className="inline-block px-3 py-1 bg-red-500 text-white text-xs font-bold rounded-full mb-2 shadow">
                                  CAPTURED
                                </div>
                                <h3 className="text-2xl font-black text-slate-800 mb-1 leading-tight">
                                  {featuredOffice.name}
                                </h3>
                                {featuredOffice.contact && (
                                  <p className="text-sm text-slate-600 font-semibold mb-3">
                                    Contact: {featuredOffice.contact}
                                  </p>
                                )}
                                <div className="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-500 to-cyan-500 text-white rounded-xl shadow-lg font-bold">
                                  <Icon name="Phone" className="w-5 h-5" />
                                  {featuredOffice.number}
                                </div>
                              </div>
                            </div>

                            <div className="mt-4 pt-4 border-t-2 border-orange-200">
                              <p className="text-xs text-slate-600 font-semibold">
                                💡 Keep typing to discover more offices in your Dex!
                              </p>
                            </div>
                          </div>
                        </div>
                      )}

                      {/* Search Results */}
                      {searchQuery && filteredOffices.length > 0 && (
                        <div className="space-y-2 max-h-64 overflow-y-auto">
                          <div className="flex items-center gap-2 mb-2">
                            <div className="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                            <p className="text-sm font-bold text-slate-700">
                              Found {filteredOffices.length} Office{filteredOffices.length !== 1 ? 's' : ''}
                            </p>
                          </div>
                          {filteredOffices.map((office) => (
                            <div
                              key={office.id}
                              onClick={() => handleOfficeClick(office)}
                              className="bg-white rounded-xl p-4 shadow-md hover:shadow-xl transition-all cursor-pointer border-2 border-slate-200 hover:border-yellow-400"
                            >
                              <div className="flex items-center gap-3">
                                <Icon name="Building2" className="w-5 h-5 text-red-600 flex-shrink-0" />
                                <div className="flex-1 min-w-0">
                                  <h4 className="font-bold text-slate-800 truncate">{office.name}</h4>
                                  {office.contact && (
                                    <p className="text-xs text-slate-600">{office.contact}</p>
                                  )}
                                  <div className="flex items-center gap-1 text-sm text-blue-600 mt-1">
                                    <Icon name="Phone" className="w-4 h-4" />
                                    <span className="font-semibold">{office.number}</span>
                                  </div>
                                </div>
                              </div>
                            </div>
                          ))}
                        </div>
                      )}
                    </div>
                  </div>

                  {/* Control Buttons */}
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6">
                    <button
                      onClick={() => setShowAllModal(true)}
                      className="bg-gradient-to-r from-yellow-400 to-yellow-500 hover:from-yellow-300 hover:to-yellow-400 text-slate-900 px-6 py-4 rounded-2xl font-black text-lg flex items-center justify-center gap-3 transition-all shadow-xl hover:shadow-2xl border-3 border-yellow-600 hover:scale-105"
                    >
                      <Icon name="List" className="w-6 h-6" />
                      View All
                    </button>
                    <button
                      onClick={() => setShowAddModal(true)}
                      className="bg-gradient-to-r from-green-400 to-emerald-500 hover:from-green-300 hover:to-emerald-400 text-white px-6 py-4 rounded-2xl font-black text-lg flex items-center justify-center gap-3 transition-all shadow-xl hover:shadow-2xl border-3 border-green-600 hover:scale-105"
                    >
                      <Icon name="Plus" className="w-6 h-6" />
                      Catch New
                    </button>
                  </div>
                </div>
              </div>
            </div>

            {/* Recent Captures */}
            <div className="mt-8 relative">
              <div className="absolute -inset-1 bg-gradient-to-br from-orange-500 to-yellow-500 rounded-3xl blur opacity-50"></div>
              <div className="relative bg-gradient-to-br from-orange-100 to-yellow-50 border-4 border-orange-400 rounded-3xl shadow-2xl p-6">
                <div className="flex items-center gap-3 mb-5">
                  <div className="w-3 h-3 bg-green-500 rounded-full animate-pulse shadow-lg"></div>
                  <h2 className="text-3xl font-black text-slate-800">Recent Captures</h2>
                </div>

                {recentSearches.length === 0 ? (
                  <div className="text-center py-12">
                    <Icon name="Search" className="w-20 h-20 text-slate-400 mx-auto mb-4" />
                    <p className="text-slate-600 font-bold text-lg">No captures yet!</p>
                    <p className="text-sm text-slate-500 mt-2">Search for an office to add it to your recent captures.</p>
                  </div>
                ) : (
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {recentSearches.map((office) => (
                      <div
                        key={office.id}
                        className="bg-white rounded-2xl border-3 border-slate-300 p-5 hover:border-orange-400 transition-all shadow-lg hover:shadow-xl cursor-pointer"
                        onClick={() => handleOfficeClick(office)}
                      >
                        <div className="flex items-center gap-4">
                          <div className="w-16 h-16 rounded-xl bg-gradient-to-br from-red-400 to-orange-500 flex items-center justify-center text-white text-2xl font-black shadow-lg">
                            {office.name?.[0]?.toUpperCase() || 'O'}
                          </div>
                          <div className="flex-1 min-w-0">
                            <h3 className="text-lg font-bold text-slate-800 truncate">
                              {office.name}
                            </h3>
                            {office.contact && (
                              <p className="text-sm text-slate-600 truncate">{office.contact}</p>
                            )}
                            <div className="flex items-center gap-2 text-blue-600 mt-1">
                              <Icon name="Phone" className="w-4 h-4" />
                              <span className="font-semibold text-sm">{office.number}</span>
                            </div>
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            </div>

            {/* View All Modal */}
            {showAllModal && (
              <div className="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4 z-50">
                <div className="bg-gradient-to-br from-red-50 to-orange-50 rounded-3xl shadow-2xl max-w-4xl w-full max-h-[85vh] overflow-hidden flex flex-col border-4 border-red-400">
                  <div className="flex items-center justify-between p-6 border-b-4 border-red-300 bg-gradient-to-r from-red-500 to-orange-500">
                    <h2 className="text-3xl font-black text-white drop-shadow-lg">All Offices ({offices.length})</h2>
                    <button
                      onClick={() => setShowAllModal(false)}
                      className="p-3 bg-white/20 hover:bg-white/30 rounded-xl transition-colors backdrop-blur"
                    >
                      <Icon name="X" className="w-6 h-6 text-white" />
                    </button>
                  </div>

                  <div className="flex-1 overflow-y-auto p-6">
                    {offices.length === 0 ? (
                      <div className="text-center py-12">
                        <Icon name="Building2" className="w-20 h-20 text-slate-400 mx-auto mb-4" />
                        <p className="text-slate-600 font-bold text-xl">No offices in your Dex yet!</p>
                        <p className="text-sm text-slate-500 mt-2">Start catching offices to build your directory.</p>
                      </div>
                    ) : (
                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {offices.map((office) => (
                          <div
                            key={office.id}
                            onClick={() => {
                              handleOfficeClick(office);
                              setShowAllModal(false);
                            }}
                            className="bg-white rounded-2xl shadow-md p-5 hover:shadow-xl transition-all cursor-pointer border-2 border-slate-200 hover:border-orange-400"
                          >
                            <div className="flex items-start justify-between gap-3">
                              <div className="flex-1 min-w-0">
                                <div className="flex items-center gap-3 mb-2">
                                  <Icon name="Building2" className="w-5 h-5 text-red-600 flex-shrink-0" />
                                  <h3 className="text-lg font-bold text-slate-800 truncate">
                                    {office.name}
                                  </h3>
                                </div>
                                {office.contact && (
                                  <p className="text-sm text-slate-600 mb-2 ml-8">{office.contact}</p>
                                )}
                                <div className="flex items-center gap-2 text-blue-600 ml-8">
                                  <Icon name="Phone" className="w-4 h-4" />
                                  <span className="font-semibold">{office.number}</span>
                                </div>
                              </div>
                              <div className="flex gap-2">
                                <button
                                  onClick={(e) => {
                                    e.stopPropagation();
                                    startEdit(office);
                                    setShowAllModal(false);
                                  }}
                                  className="p-2 text-slate-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                >
                                  <Icon name="Edit2" className="w-5 h-5" />
                                </button>
                                <button
                                  onClick={(e) => {
                                    e.stopPropagation();
                                    deleteOffice(office.id);
                                  }}
                                  className="p-2 text-slate-600 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                >
                                  <Icon name="Trash2" className="w-5 h-5" />
                                </button>
                              </div>
                            </div>
                          </div>
                        ))}
                      </div>
                    )}
                  </div>
                </div>
              </div>
            )}

            {/* Add Office Modal */}
            {showAddModal && (
              <div className="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4 z-50">
                <div className="bg-white rounded-3xl shadow-2xl max-w-md w-full p-8 border-4 border-green-400">
                  <div className="flex items-center justify-between mb-6">
                    <h2 className="text-3xl font-black text-slate-800">Catch New Office</h2>
                    <button
                      onClick={() => setShowAddModal(false)}
                      className="p-2 hover:bg-green-50 rounded-lg transition-colors"
                    >
                      <Icon name="X" className="w-6 h-6 text-slate-600" />
                    </button>
                  </div>

                  <div className="space-y-4">
                    <div>
                      <label className="block text-sm font-semibold text-slate-700 mb-2">
                        Office Name
                      </label>
                      <input
                        type="text"
                        placeholder="e.g., Main Office"
                        value={newOffice.name}
                        onChange={(e) => setNewOffice({ ...newOffice, name: e.target.value })}
                        className="w-full px-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none focus:border-green-500 transition-colors"
                      />
                    </div>

                    <div>
                      <label className="block text-sm font-semibold text-slate-700 mb-2">
                        Contact Person
                      </label>
                      <input
                        type="text"
                        placeholder="e.g., John Smith (optional)"
                        value={newOffice.contact}
                        onChange={(e) => setNewOffice({ ...newOffice, contact: e.target.value })}
                        className="w-full px-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none focus:border-green-500 transition-colors"
                      />
                    </div>

                    <div>
                      <label className="block text-sm font-semibold text-slate-700 mb-2">
                        Phone Number
                      </label>
                      <input
                        type="tel"
                        placeholder="e.g., (123) 456-7890"
                        value={newOffice.number}
                        onChange={(e) => setNewOffice({ ...newOffice, number: e.target.value })}
                        className="w-full px-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none focus:border-green-500 transition-colors"
                      />
                    </div>
                  </div>

                  <div className="flex gap-3 mt-6">
                    <button
                      onClick={() => setShowAddModal(false)}
                      className="flex-1 px-4 py-3 border-2 border-slate-200 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-colors"
                    >
                      Cancel
                    </button>
                    <button
                      onClick={addOffice}
                      className="flex-1 px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-500 text-white rounded-xl font-black hover:from-green-400 hover:to-emerald-400 transition-colors shadow-lg"
                    >
                      Add Office
                    </button>
                  </div>
                </div>
              </div>
            )}

            {/* Edit Office Modal */}
            {showEditModal && editingOffice && (
              <div className="fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4 z-50">
                <div className="bg-white rounded-3xl shadow-2xl max-w-md w-full p-8 border-4 border-blue-400">
                  <div className="flex items-center justify-between mb-6">
                    <h2 className="text-3xl font-black text-slate-800">Update Office</h2>
                    <button
                      onClick={() => {
                        setShowEditModal(false);
                        setEditingOffice(null);
                      }}
                      className="p-2 hover:bg-blue-50 rounded-lg transition-colors"
                    >
                      <Icon name="X" className="w-6 h-6 text-slate-600" />
                    </button>
                  </div>

                  <div className="space-y-4">
                    <div>
                      <label className="block text-sm font-semibold text-slate-700 mb-2">
                        Office Name
                      </label>
                      <input
                        type="text"
                        placeholder="e.g., Main Office"
                        value={editingOffice.name}
                        onChange={(e) => setEditingOffice({ ...editingOffice, name: e.target.value })}
                        className="w-full px-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none focus:border-blue-500 transition-colors"
                      />
                    </div>

                    <div>
                      <label className="block text-sm font-semibold text-slate-700 mb-2">
                        Contact Person
                      </label>
                      <input
                        type="text"
                        placeholder="e.g., John Smith (optional)"
                        value={editingOffice.contact || ''}
                        onChange={(e) => setEditingOffice({ ...editingOffice, contact: e.target.value })}
                        className="w-full px-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none focus:border-blue-500 transition-colors"
                      />
                    </div>

                    <div>
                      <label className="block text-sm font-semibold text-slate-700 mb-2">
                        Phone Number
                      </label>
                      <input
                        type="tel"
                        placeholder="e.g., (123) 456-7890"
                        value={editingOffice.number}
                        onChange={(e) => setEditingOffice({ ...editingOffice, number: e.target.value })}
                        className="w-full px-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none focus:border-blue-500 transition-colors"
                      />
                    </div>
                  </div>

                  <div className="flex gap-3 mt-6">
                    <button
                      onClick={() => {
                        setShowEditModal(false);
                        setEditingOffice(null);
                      }}
                      className="flex-1 px-4 py-3 border-2 border-slate-200 text-slate-700 rounded-xl font-semibold hover:bg-slate-50 transition-colors"
                    >
                      Cancel
                    </button>
                    <button
                      onClick={saveEdit}
                      className="flex-1 px-4 py-3 bg-gradient-to-r from-blue-500 to-cyan-500 text-white rounded-xl font-black hover:from-blue-400 hover:to-cyan-400 transition-colors shadow-lg"
                    >
                      Save Changes
                    </button>
                  </div>
                </div>
              </div>
            )}
          </div>
        </div>
      );
    }

    ReactDOM.createRoot(document.getElementById('root')).render(<OfficeDirectory />);
  </script>
</body>
</html>


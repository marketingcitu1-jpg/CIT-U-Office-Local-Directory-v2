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
        <div className="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100 p-4 sm:p-8">
          <div className="max-w-4xl mx-auto">
            {/* Header */}
            <div className="mb-8">
              <h1 className="text-4xl font-bold text-slate-800 mb-2">CIT-U Office Local Directory</h1>
              <p className="text-slate-600">Search and manage your office contacts</p>
            </div>

            {/* Search and Action Buttons */}
            <div className="bg-white rounded-2xl shadow-lg p-6 mb-6">
              <div className="flex flex-col sm:flex-row gap-4 mb-4">
                <div className="flex-1 relative">
                  <Icon name="Search" className="absolute left-4 top-1/2 transform -translate-y-1/2 text-slate-400 w-5 h-5" />
                  <input
                    type="text"
                    placeholder="Search offices..."
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    className="w-full pl-12 pr-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none focus:border-blue-500 transition-colors"
                  />
                </div>
              </div>

              <div className="flex flex-col sm:flex-row gap-3">
                <button
                  onClick={() => setShowAllModal(true)}
                  className="bg-slate-700 hover:bg-slate-800 text-white px-6 py-3 rounded-xl font-semibold flex items-center justify-center gap-2 transition-colors shadow-md"
                >
                  <Icon name="List" className="w-5 h-5" />
                  View All Directories
                </button>
                <button
                  onClick={() => setShowAddModal(true)}
                  className="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-xl font-semibold flex items-center justify-center gap-2 transition-colors shadow-md"
                >
                  <Icon name="Plus" className="w-5 h-5" />
                  Add Office
                </button>
              </div>

              {searchQuery && filteredOffices.length > 0 && (
                <div className="mt-6 space-y-2">
                  <h3 className="text-sm font-semibold text-slate-700 mb-3">Search Results ({filteredOffices.length})</h3>
                  {filteredOffices.map((office) => (
                    <div
                      key={office.id}
                      onClick={() => handleOfficeClick(office)}
                      className="bg-maroon-800 rounded-xl shadow-md p-4 hover:shadow-lg transition-shadow cursor-pointer"
                      style={{ backgroundColor: '#800020' }}
                    >
                      <div className="flex items-center justify-between">
                        <div className="flex-1 min-w-0">
                          <div className="flex items-center gap-3 mb-1">
                            <Icon name="Building2" className="w-5 h-5 text-white flex-shrink-0" />
                            <h3 className="text-base font-semibold text-white truncate">
                              {office.name}
                            </h3>
                          </div>
                          {office.contact && (
                            <div className="text-sm text-gray-200 ml-8 mb-1">
                              Contact: {office.contact}
                            </div>
                          )}
                          <div className="flex items-center gap-2 text-gray-200 ml-8">
                            <Icon name="Phone" className="w-4 h-4 flex-shrink-0" />
                            <a
                              href={`tel:${office.number}`}
                              className="hover:text-white transition-colors font-medium"
                              onClick={(e) => e.stopPropagation()}
                            >
                              {office.number}
                            </a>
                          </div>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>

            {/* Recently Searched */}
            <div className="bg-white rounded-2xl shadow-lg p-6">
              <h2 className="text-2xl font-bold text-slate-800 mb-4">Recently Searched</h2>

              {recentSearches.length === 0 ? (
                <div className="text-center py-12">
                  <Icon name="Search" className="w-16 h-16 text-slate-300 mx-auto mb-4" />
                  <p className="text-slate-500">No recent searches yet</p>
                  <p className="text-sm text-slate-400 mt-2">Search for an office to see it here</p>
                </div>
              ) : (
                <div className="space-y-3">
                  {recentSearches.map((office) => (
                    <div
                      key={office.id}
                      className="bg-maroon-800 rounded-xl shadow-md p-5 hover:shadow-lg transition-shadow"
                      style={{ backgroundColor: '#800020' }}
                    >
                      <div className="flex items-center justify-between">
                        <div className="flex-1 min-w-0">
                          <div className="flex items-center gap-3 mb-2">
                            <Icon name="Building2" className="w-5 h-5 text-white flex-shrink-0" />
                            <h3 className="text-lg font-semibold text-white truncate">
                              {office.name}
                            </h3>
                          </div>
                          {office.contact && (
                            <div className="text-sm text-gray-200 ml-8 mb-1">
                              Contact: {office.contact}
                            </div>
                          )}
                          <div className="flex items-center gap-2 text-gray-200 ml-8">
                            <Icon name="Phone" className="w-4 h-4 flex-shrink-0" />
                            <a
                              href={`tel:${office.number}`}
                              className="hover:text-white transition-colors font-medium"
                            >
                              {office.number}
                            </a>
                          </div>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </div>

            {/* View All Directories Modal */}
            {showAllModal && (
              <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
                <div className="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[80vh] overflow-hidden flex flex-col">
                  <div className="flex items-center justify-between p-6 border-b border-slate-200">
                    <h2 className="text-2xl font-bold text-slate-800">All Directories ({offices.length})</h2>
                    <button
                      onClick={() => setShowAllModal(false)}
                      className="p-2 hover:bg-slate-100 rounded-lg transition-colors"
                    >
                      <Icon name="X" className="w-5 h-5 text-slate-600" />
                    </button>
                  </div>

                  <div className="flex-1 overflow-y-auto p-6">
                    {offices.length === 0 ? (
                      <div className="text-center py-12">
                        <Icon name="Building2" className="w-16 h-16 text-slate-300 mx-auto mb-4" />
                        <p className="text-slate-500">No offices yet</p>
                        <p className="text-sm text-slate-400 mt-2">Add your first office to get started</p>
                      </div>
                    ) : (
                      <div className="space-y-3">
                        {offices.map((office) => (
                          <div
                            key={office.id}
                            onClick={() => {
                              handleOfficeClick(office);
                              setShowAllModal(false);
                            }}
                            className="bg-maroon-800 rounded-xl shadow-md p-5 hover:shadow-lg transition-shadow cursor-pointer"
                            style={{ backgroundColor: '#800020' }}
                          >
                            <div className="flex items-center justify-between">
                              <div className="flex-1 min-w-0">
                                <div className="flex items-center gap-3 mb-2">
                                  <Icon name="Building2" className="w-5 h-5 text-white flex-shrink-0" />
                                  <h3 className="text-lg font-semibold text-white truncate">
                                    {office.name}
                                  </h3>
                                </div>
                                {office.contact && (
                                  <div className="text-sm text-gray-200 ml-8 mb-1">
                                    Contact: {office.contact}
                                  </div>
                                )}
                                <div className="flex items-center gap-2 text-gray-200 ml-8">
                                  <Icon name="Phone" className="w-4 h-4 flex-shrink-0" />
                                  <a
                                    href={`tel:${office.number}`}
                                    className="hover:text-white transition-colors font-medium"
                                    onClick={(e) => e.stopPropagation()}
                                  >
                                    {office.number}
                                  </a>
                                </div>
                              </div>
                              <div className="flex gap-2">
                                <button
                                  onClick={(e) => {
                                    e.stopPropagation();
                                    startEdit(office);
                                    setShowAllModal(false);
                                  }}
                                  className="p-2 text-gray-200 hover:text-white hover:bg-red-900 rounded-lg transition-colors"
                                  aria-label="Edit office"
                                >
                                  <Icon name="Edit2" className="w-5 h-5" />
                                </button>
                                <button
                                  onClick={(e) => {
                                    e.stopPropagation();
                                    deleteOffice(office.id);
                                  }}
                                  className="p-2 text-gray-200 hover:text-white hover:bg-red-900 rounded-lg transition-colors"
                                  aria-label="Delete office"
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
              <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
                <div className="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
                  <div className="flex items-center justify-between mb-6">
                    <h2 className="text-2xl font-bold text-slate-800">Add New Office</h2>
                    <button
                      onClick={() => setShowAddModal(false)}
                      className="p-2 hover:bg-slate-100 rounded-lg transition-colors"
                    >
                      <Icon name="X" className="w-5 h-5 text-slate-600" />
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
                        value={newOffice.contact}
                        onChange={(e) => setNewOffice({ ...newOffice, contact: e.target.value })}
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
                        value={newOffice.number}
                        onChange={(e) => setNewOffice({ ...newOffice, number: e.target.value })}
                        className="w-full px-4 py-3 border-2 border-slate-200 rounded-xl focus:outline-none focus:border-blue-500 transition-colors"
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
                      className="flex-1 px-4 py-3 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 transition-colors shadow-md"
                    >
                      Add Office
                    </button>
                  </div>
                </div>
              </div>
            )}

            {/* Edit Office Modal */}
            {showEditModal && editingOffice && (
              <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
                <div className="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
                  <div className="flex items-center justify-between mb-6">
                    <h2 className="text-2xl font-bold text-slate-800">Edit Office</h2>
                    <button
                      onClick={() => {
                        setShowEditModal(false);
                        setEditingOffice(null);
                      }}
                      className="p-2 hover:bg-slate-100 rounded-lg transition-colors"
                    >
                      <Icon name="X" className="w-5 h-5 text-slate-600" />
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
                      className="flex-1 px-4 py-3 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 transition-colors shadow-md"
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


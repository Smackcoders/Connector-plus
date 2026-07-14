import { Visibility, Delete } from "@mui/icons-material";
import { useState, useEffect } from "react";
import { Box, Table, TableBody, TableCell, TableContainer, TableHead, TableRow, IconButton, Typography, Alert, Button, TextField, InputAdornment, TablePagination, CircularProgress } from "@mui/material";
import SearchIcon from '@mui/icons-material/Search';
import { useDispatch } from "react-redux";
import { setBucketValue, setBucketRender } from "../../../Store/Slice/databucketSlice";
import axios from "axios";
import { showNotification } from "../../../Store/Slice/notificationSlice";


declare const smack_ccp_data: { ajax_url: string; nonce: string; admin_page_url: string; imagePath: string; callback_url: string } | undefined;

export default function DataBucketListPage() {
    const dispatch = useDispatch()
    const [searchTerm, setSearchTerm] = useState<string>('');
    const [pageLoading, setPageLoading] = useState(true);
    const [logs, setLogs] = useState<any[]>([]);

    const [isFetching, setIsFetching] = useState(false);
    const [totalRows, setTotalRows] = useState(0);

    const [filterType, setFilterType] = useState<'all' | 'crm' | 'desk'>('all');
    const [page, setPage] = useState(0);
    const [rowsPerPage, setRowsPerPage] = useState(20);

    const handleSearchChange = (event: React.ChangeEvent<HTMLInputElement>) => {
        setSearchTerm(event.target.value);
        setPage(0); // Reset page on search
    };

    const handleFilterChange = (type: 'all' | 'crm' | 'desk') => {
        setFilterType(type);
        setPage(0); // Reset page on filter
    };

    const handleChangePage = (event: unknown, newPage: number) => {
        setPage(newPage);
    };

    const handleChangeRowsPerPage = (event: React.ChangeEvent<HTMLInputElement>) => {
        setRowsPerPage(parseInt(event.target.value, 10));
        setPage(0);
    };

    const handleViewClick = (row: any) => {
        dispatch(setBucketValue(row));
        dispatch(setBucketRender("View"));
    }

    const handleClearLogs = async () => {
        if (!window.confirm("Are you sure you want to delete all logs permanently?")) {
            return;
        }

        const formData = new FormData();
        formData.append("action", "smack_ccp_clear_logs");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            if (response.data.success) {
                setLogs([]);
                dispatch(showNotification({ message: "All logs cleared successfully!", severity: "success" }));
            } else {
                dispatch(showNotification({
                    message: "Failed to clear logs: " + (response.data.data?.message || "Unknown error"),
                    severity: "error"
                }));
            }
        } catch (error) {
            console.error("Error clearing logs:", error);
            dispatch(showNotification({ message: "An error occurred while clearing logs.", severity: "error" }));
        }
    }

    useEffect(() => {
        const fetchData = async () => {
            setIsFetching(true);
            const formData = new FormData();
            formData.append("action", "smack_ccp_get_logs");
            formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
            formData.append("limit", rowsPerPage.toString());
            formData.append("offset", (page * rowsPerPage).toString());
            formData.append("search", searchTerm);
            formData.append("filter", filterType);

            try {
                const response = await axios({
                    url: smack_ccp_data?.ajax_url,
                    method: "post",
                    data: formData,
                    headers: { "Content-Type": "multipart/form-data" },
                });

                if (response.data.success && response.data.data.logs) {
                    setLogs(response.data.data.logs);
                    setTotalRows(response.data.data.total || 0);
                }
            } catch (error) {
                console.error("Error during AJAX call:", error);
            } finally {
                setPageLoading(false);
                setIsFetching(false);
            }
        };

        const timeoutId = setTimeout(() => {
            fetchData();
        }, 300);
        return () => clearTimeout(timeoutId);
    }, [page, rowsPerPage, searchTerm, filterType]);

    if (pageLoading) {
        return (
            <Box sx={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', minHeight: '400px', gap: 2 }}>
                <div style={{ width: '50px', height: '50px', border: '5px solid #f3f3f3', borderTop: '5px solid #30599F', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
                <Typography variant="h6" color="#30599F" fontWeight="600">Navigating & Loading Data...</Typography>
                <Typography variant="body2" color="text.secondary">Fetching synchronization bucket via AJAX...</Typography>
                <style>
                    {`@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }`}
                </style>
            </Box>
        );
    }

    return (
        <Box sx={{ p: 1 }}>
            <Alert
                severity="info"
                sx={{
                    mb: 4,
                    borderRadius: '12px',
                    backgroundColor: '#ffffff',
                    border: '1px solid #eaedf2',
                    color: '#1d2327',
                    fontSize: '13px',
                    '& .MuiAlert-icon': { color: '#3858e9' }
                }}
            >
                <strong style={{ fontWeight: 600 }}>Synchronization Log:</strong> Monitor your data flow in real-time. This log captures every transaction between your forms and integration providers. Use the filters to drill down into specific data buckets.
            </Alert>

            <Box sx={{
                display: "flex",
                flexDirection: { xs: 'column', lg: 'row' },
                flexWrap: 'wrap',
                justifyContent: "space-between",
                alignItems: { xs: 'stretch', lg: 'center' },
                gap: 2,
                mb: 4,
                backgroundColor: '#ffffff',
                p: 3,
                borderRadius: '12px',
                border: '1px solid #eaedf2',
                boxShadow: 'none'
            }}>
                <Box sx={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 2 }}>
                    <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: '16px', display: 'flex', alignItems: 'center', gap: 1.5, whiteSpace: 'nowrap' }}>
                        <span style={{ fontSize: '20px' }}>📊</span> Log Records
                    </Typography>

                    <Box sx={{
                        display: 'flex',
                        flexWrap: 'wrap',
                        backgroundColor: '#f8fafc',
                        p: 0.5,
                        borderRadius: '8px',
                        border: '1px solid #eaedf2'
                    }}>
                        <Button
                            size="small"
                            onClick={() => handleFilterChange('all')}
                            sx={{
                                borderRadius: '6px',
                                px: 3,
                                textTransform: 'none',
                                fontWeight: 600,
                                fontSize: '13px',
                                backgroundColor: filterType === 'all' ? '#ffffff' : 'transparent',
                                color: filterType === 'all' ? '#3858e9' : '#50575e',
                                boxShadow: filterType === 'all' ? '0 1px 3px rgba(0,0,0,0.05)' : 'none',
                                '&:hover': { backgroundColor: filterType === 'all' ? '#ffffff' : '#f1f5f9', color: filterType === 'all' ? '#3858e9' : '#1d2327' }
                            }}
                        >All Logs</Button>
                        <Button
                            size="small"
                            onClick={() => handleFilterChange('crm')}
                            sx={{
                                borderRadius: '6px',
                                px: 3,
                                textTransform: 'none',
                                fontWeight: 600,
                                fontSize: '13px',
                                backgroundColor: filterType === 'crm' ? '#ffffff' : 'transparent',
                                color: filterType === 'crm' ? '#3858e9' : '#50575e',
                                boxShadow: filterType === 'crm' ? '0 1px 3px rgba(0,0,0,0.05)' : 'none',
                                '&:hover': { backgroundColor: filterType === 'crm' ? '#ffffff' : '#f1f5f9', color: filterType === 'crm' ? '#3858e9' : '#1d2327' }
                            }}
                        >CRM Only</Button>
                        <Button
                            size="small"
                            onClick={() => handleFilterChange('desk')}
                            sx={{
                                borderRadius: '6px',
                                px: 3,
                                textTransform: 'none',
                                fontWeight: 600,
                                fontSize: '13px',
                                backgroundColor: filterType === 'desk' ? '#ffffff' : 'transparent',
                                color: filterType === 'desk' ? '#3858e9' : '#50575e',
                                boxShadow: filterType === 'desk' ? '0 1px 3px rgba(0,0,0,0.05)' : 'none',
                                '&:hover': { backgroundColor: filterType === 'desk' ? '#ffffff' : '#f1f5f9', color: filterType === 'desk' ? '#3858e9' : '#1d2327' }
                            }}
                        >Helpdesk</Button>
                    </Box>
                </Box>

                <Box sx={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 2 }}>
                    <Box sx={{ width: { xs: '100%', sm: '240px', md: '280px' }, flex: { xs: '1 1 100%', sm: '0 0 auto' } }}>
                        <TextField
                            fullWidth
                            placeholder="Search logs..."
                            value={searchTerm}
                            onChange={handleSearchChange}
                            InputProps={{
                                startAdornment: (
                                    <InputAdornment position="start">
                                        <SearchIcon sx={{ color: '#9ca3af', fontSize: '20px' }} />
                                    </InputAdornment>
                                )
                            }}
                            sx={{
                                '& .MuiOutlinedInput-root': {
                                    backgroundColor: '#ffffff',
                                    borderRadius: '8px',
                                    fontSize: '13px',
                                    height: '40px',
                                    paddingLeft: '12px',
                                    '& fieldset': {
                                        borderColor: '#eaedf2',
                                    },
                                    '&:hover fieldset': {
                                        borderColor: '#eaedf2',
                                    },
                                    '&.Mui-focused fieldset': {
                                        borderColor: '#3858e9',
                                        borderWidth: '1px',
                                    },
                                    '& input': {
                                        padding: '0 10px',
                                        height: '40px',
                                        boxSizing: 'border-box',
                                        border: 'none',
                                        backgroundColor: 'transparent',
                                        boxShadow: 'none',
                                        outline: 'none'
                                    },
                                    '& input:focus': {
                                        border: 'none',
                                        boxShadow: 'none',
                                        outline: 'none'
                                    }
                                }
                            }}
                        />
                    </Box>
                    <Button
                        variant="outlined"
                        color="error"
                        size="medium"
                        startIcon={<Delete />}
                        onClick={handleClearLogs}
                        sx={{
                            textTransform: 'none',
                            height: '40px',
                            borderRadius: '8px',
                            fontWeight: 600,
                            fontSize: '13px',
                            px: 3,
                            whiteSpace: 'nowrap',
                            borderColor: '#fee2e2',
                            backgroundColor: '#ffffff',
                            color: '#ef4444',
                            '&:hover': { backgroundColor: '#fef2f2', borderColor: '#ef4444' }
                        }}
                    >
                        Purge All Logs
                    </Button>
                </Box>
            </Box>

            <TableContainer sx={{
                maxHeight: 600,
                maxWidth: '100%',
                overflowX: 'auto',
                borderRadius: '12px',
                border: '1px solid #eaedf2',
                backgroundColor: '#ffffff',
                boxShadow: 'none',
                '&::-webkit-scrollbar': { width: '6px', height: '6px' },
                '&::-webkit-scrollbar-thumb': { backgroundColor: '#cbd5e1', borderRadius: '10px' },
                '&::-webkit-scrollbar-track': { backgroundColor: '#f1f5f9', borderRadius: '10px' }
            }}>
                <Table stickyHeader sx={{ minWidth: 720 }}>
                    <TableHead>
                        <TableRow>
                            <TableCell sx={{ fontWeight: 600, color: '#50575e', textTransform: 'uppercase', fontSize: '11px', letterSpacing: '0.5px', backgroundColor: '#f8fafc', py: 2, minWidth: '150px' }}>Form Name</TableCell>
                            <TableCell sx={{ fontWeight: 600, color: '#50575e', textTransform: 'uppercase', fontSize: '11px', letterSpacing: '0.5px', backgroundColor: '#f8fafc', py: 2 }}>Form Type</TableCell>
                            <TableCell sx={{ fontWeight: 600, color: '#50575e', textTransform: 'uppercase', fontSize: '11px', letterSpacing: '0.5px', backgroundColor: '#f8fafc', py: 2 }}>Sync Date/Time</TableCell>
                            <TableCell sx={{ fontWeight: 600, color: '#50575e', textTransform: 'uppercase', fontSize: '11px', letterSpacing: '0.5px', backgroundColor: '#f8fafc', py: 2 }}>Status</TableCell>
                            <TableCell sx={{ fontWeight: 600, color: '#50575e', textTransform: 'uppercase', fontSize: '11px', letterSpacing: '0.5px', backgroundColor: '#f8fafc', py: 2 }}>Response ID</TableCell>
                            <TableCell sx={{ fontWeight: 600, color: '#50575e', textTransform: 'uppercase', fontSize: '11px', letterSpacing: '0.5px', backgroundColor: '#f8fafc', py: 2, textAlign: 'center' }}>Inspect</TableCell>
                        </TableRow>
                    </TableHead>
                    <TableBody>
                        {isFetching ? (
                            <TableRow>
                                <TableCell colSpan={6} sx={{ textAlign: 'center', py: 8 }}>
                                    <CircularProgress size={32} sx={{ color: '#3858e9' }} />
                                    <Typography variant="body2" sx={{ color: '#64748b', mt: 2 }}>Fetching records...</Typography>
                                </TableCell>
                            </TableRow>
                        ) : logs.length === 0 ? (
                            <TableRow>
                                <TableCell colSpan={6} sx={{ textAlign: 'center', py: 8 }}>
                                    <Typography variant="body1" sx={{ color: '#50575e', fontWeight: 500, fontSize: '13px' }}>No synchronization logs found matching your criteria.</Typography>
                                </TableCell>
                            </TableRow>
                        ) : (
                            logs.map((row, index) => (
                                <TableRow key={index} sx={{ '&:hover': { backgroundColor: '#f8fafc' } }}>
                                    <TableCell sx={{ 
                                        fontWeight: 600, 
                                        color: '#1d2327', 
                                        fontSize: '13px',
                                        maxWidth: '220px',
                                        whiteSpace: 'nowrap',
                                        overflow: 'hidden',
                                        textOverflow: 'ellipsis'
                                    }} title={row.form_name}>{row.form_name}</TableCell>
                                    <TableCell>
                                        <Box component="span" sx={{ px: 1.5, py: 0.5, borderRadius: '6px', backgroundColor: '#f1f5f9', fontSize: '11px', fontWeight: 600, color: '#50575e', textTransform: 'capitalize' }}>
                                            {row.form_type}
                                        </Box>
                                    </TableCell>
                                    <TableCell sx={{ color: '#50575e', fontSize: '13px' }}>{row.submitted_at}</TableCell>
                                    <TableCell>
                                        <Box sx={{
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                            gap: 0.5,
                                            px: 1.5,
                                            py: 0.5,
                                            borderRadius: '20px',
                                            backgroundColor: row.status === 'success' ? '#ecfdf5' : '#fef2f2',
                                            color: row.status === 'success' ? '#10b981' : '#ef4444',
                                            fontWeight: 600,
                                            fontSize: '11px',
                                            textTransform: 'uppercase'
                                        }}>
                                            <Box sx={{ width: 6, height: 6, borderRadius: '50%', backgroundColor: row.status === 'success' ? '#10b981' : '#ef4444' }} />
                                            {row.status}
                                        </Box>
                                    </TableCell>
                                    <TableCell>
                                        {row.return_id ? (
                                            <Typography variant="body2" sx={{ fontFamily: 'monospace', fontSize: '11px', color: '#3858e9', backgroundColor: '#eef2ff', p: '4px 8px', borderRadius: '4px', border: '1px solid #e0e7ff', display: 'inline-block' }}>
                                                {row.return_id}
                                            </Typography>
                                        ) : (
                                            <Typography variant="body2" sx={{ color: '#9ca3af', fontStyle: 'italic', fontSize: '11px' }}>no-id-returned</Typography>
                                        )}
                                    </TableCell>
                                    <TableCell sx={{ textAlign: 'center' }}>
                                        <IconButton
                                            size="small"
                                            onClick={() => handleViewClick(row)}
                                            sx={{
                                                color: '#3858e9',
                                                backgroundColor: '#f8fafc',
                                                borderRadius: '6px',
                                                border: '1px solid #eaedf2',
                                                '&:hover': { backgroundColor: '#3858e9', color: '#ffffff' }
                                            }}
                                        >
                                            <Visibility fontSize="small" />
                                        </IconButton>
                                    </TableCell>
                                </TableRow>
                            ))
                        )}
                    </TableBody>
                </Table>
            </TableContainer>
            <Box sx={{ display: 'flex', justifyContent: 'flex-end', alignItems: 'center', mt: 2, backgroundColor: '#ffffff', p: 1, borderRadius: '12px', border: '1px solid #eaedf2' }}>
                <TablePagination
                    rowsPerPageOptions={[10, 20, 50, 100]}
                    component="div"
                    count={totalRows}
                    rowsPerPage={rowsPerPage}
                    page={page}
                    onPageChange={handleChangePage}
                    onRowsPerPageChange={handleChangeRowsPerPage}
                    sx={{ border: 'none' }}
                />
            </Box>
        </Box>
    );
}

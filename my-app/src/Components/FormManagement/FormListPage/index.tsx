import { Box, Button, Table, TableBody, TableCell, TableContainer, TableHead, TableRow, IconButton, Typography, Chip, Alert, TextField, InputAdornment } from "@mui/material";
import { Edit, Delete } from "@mui/icons-material"; // Icons for edit and delete
import { useState, useEffect } from "react";
import SearchIcon from '@mui/icons-material/Search';
import { setFormData, setFormRender } from "../../../Store/Slice/formSlice";
import { useDispatch } from "react-redux";
import axios from "axios";
import { Snackbar } from "@mui/material";
import WarningAmberRoundedIcon from '@mui/icons-material/WarningAmberRounded';

import { Dialog, DialogTitle, DialogContent, DialogContentText, DialogActions } from "@mui/material";
declare const smack_ccp_data: { ajax_url: string; nonce: string; admin_page_url: string; imagePath: string; callback_url: string } | undefined;
export default function FormListPage() {
    const dispatch = useDispatch()
    const [searchTerm, setSearchTerm] = useState<string>('');
    const [listData, setListData] = useState<any>([]);
    const [isButton, setisButton] = useState<any>([])
    const [openDeleteDialog, setOpenDeleteDialog] = useState(false);
    const [formToDelete, setFormToDelete] = useState<string | null>(null);
    const [snackbarOpen, setSnackbarOpen] = useState(false);
    const [snackbarMessage, setSnackbarMessage] = useState('');
    const [snackbarSeverity, setSnackbarSeverity] = useState<'success' | 'error'>('success');
    const [pageLoading, setPageLoading] = useState(true);

    const handleSearchChange = (event: React.ChangeEvent<HTMLInputElement>) => {
        setSearchTerm(event.target.value);
    };


    // Filter data based on searchTerm
    const filteredData = listData.filter((row: any) => {
        const searchText = searchTerm.toLowerCase();
        return (
            (row.shortcode_name?.toLowerCase().includes(searchText)) ||
            (row.form_title?.toLowerCase().includes(searchText)) ||
            (row.credential_name?.toLowerCase().includes(searchText)) ||
            (row.form_type?.toLowerCase().includes(searchText)) ||
            (row.sync_to?.toLowerCase().includes(searchText))
        );
    });


    const handleAddForm = () => {
        dispatch(setFormData(null));
        dispatch(setFormRender("AddForm"));
    };
    const fetchFormList = async () => {
        if (!smack_ccp_data) {
            console.error("smack_ccp_data is not defined");
            return;
        }

        const formData = new FormData();
        formData.append("action", "smack_ccp_get_all_forms");
        formData.append("securekey", smack_ccp_data.nonce || "default_nonce_value");

        try {
            const response = await axios.post(smack_ccp_data.ajax_url, formData, {
                headers: { "Content-Type": "multipart/form-data" },
            });

            if (response.data.success) {
                setListData(response.data.data.forms);
            } else {
                console.warn("ℹ️ No forms found or fetch failed. ", response.data.message || "");
            }
        } catch (error) {
            console.error("Error during AJAX call:", error);
        } finally {
            setPageLoading(false);
        }
    };

    useEffect(() => {
        fetchFormList();
    }, []);

    const handleEdit = (formId: string) => {
        const selectedForm = listData.find((form: any) => form.form_id === formId);
        if (selectedForm) {
            dispatch(setFormData(selectedForm));
            dispatch(setFormRender("AddForm"));
        }
    };

    const handleDelete = async (formId: string | null) => {
        if (!formId) return;

        const formData = new FormData();
        formData.append("action", "smack_ccp_trash_form");
        formData.append("securekey", smack_ccp_data?.nonce || "default_nonce_value");
        formData.append("form_id", formId);

        try {
            const response = await axios({
                url: smack_ccp_data?.ajax_url,
                method: "post",
                data: formData,
                headers: { "Content-Type": "multipart/form-data" },
            });

            if (response.data.success) {
                setSnackbarSeverity("success");
                setSnackbarMessage("Form deleted successfully.");
                fetchFormList(); // ✅ refresh data
            } else {
                setSnackbarSeverity("error");
                setSnackbarMessage(response.data?.data?.message || "Failed to delete form.");
            }

            setSnackbarOpen(true);
            setOpenDeleteDialog(false);
            dispatch(setFormRender(null));
        } catch (error) {
            console.error("Error during AJAX call:", error);
            setSnackbarSeverity("error");
            setSnackbarMessage("An error occurred while deleting the form.");
            setSnackbarOpen(true);
            setOpenDeleteDialog(false);
        }
    };

    if (pageLoading) {
        return (
            <Box sx={{ display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', minHeight: '400px', gap: 2 }}>
                <div style={{ width: '50px', height: '50px', border: '5px solid #f3f3f3', borderTop: '5px solid #30599F', borderRadius: '50%', animation: 'spin 1s linear infinite' }} />
                <Typography variant="h6" color="#30599F" fontWeight="600">Navigating & Loading Data...</Typography>
                <Typography variant="body2" color="text.secondary">Fetching registered forms via AJAX...</Typography>
                <style>
                    {`@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }`}
                </style>
            </Box>
        );
    }

    return (
        <>
            <Box sx={{ padding: '0 8px' }}>
                <Alert
                    severity="info"
                    icon={<WarningAmberRoundedIcon sx={{ color: '#3858e9' }} />}
                    sx={{
                        mb: 4,
                        borderRadius: '12px',
                        backgroundColor: '#ffffff',
                        border: '1px solid #eaedf2',
                        color: '#1d2327',
                        fontSize: '13px',
                        '& .MuiAlert-message': { fontSize: '13px', lineHeight: 1.6 }
                    }}
                >
                    <strong style={{ fontWeight: 600 }}>Get Started:</strong> Select your form provider (like Contact Form 7 or Gravity Forms) by clicking the <strong style={{ fontWeight: 600 }}>Add Form</strong> button. Once added, you can map your form fields to your CRM.
                </Alert>

                <Box sx={{ 
                    display: "flex", 
                    flexDirection: { xs: 'column', md: 'row' },
                    justifyContent: "space-between", 
                    marginBottom: 3, 
                    alignItems: { xs: 'stretch', md: 'center' },
                    gap: 2
                }}>
                    <Box sx={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 2, flexWrap: 'wrap' }}>
                        <Typography variant="h6" sx={{ fontWeight: 600, color: '#1d2327', fontSize: { xs: '15px', sm: '16px' }, lineHeight: 1.4, display: 'flex', alignItems: 'center', gap: 1.5, whiteSpace: 'nowrap' }}>
                            <span style={{ fontSize: '20px' }}>📝</span> Registered Forms
                        </Typography>
                        <Button
                            variant="contained"
                            startIcon={<span style={{ fontSize: '18px', lineHeight: 1 }}>+</span>}
                            sx={{
                                backgroundColor: '#3858e9',
                                padding: { xs: '0 12px', sm: '0 20px' },
                                height: { xs: '36px', sm: '40px' },
                                textTransform: 'none',
                                fontWeight: 600,
                                fontSize: '13px',
                                borderRadius: '8px',
                                boxShadow: 'none',
                                '&:hover': { 
                                    backgroundColor: '#2945ba', 
                                    boxShadow: 'none',
                                },
                                transition: 'all 0.2s ease',
                                whiteSpace: 'nowrap'
                            }}
                            onClick={handleAddForm}
                            disabled={!isButton}
                        >
                            Add New Form
                        </Button>
                    </Box>
                    <Box sx={{ width: { xs: '100%', md: '320px' } }}>
                        <TextField
                            fullWidth
                            placeholder="Search registered forms..."
                            value={searchTerm}
                            onChange={handleSearchChange}
                            InputProps={{
                                startAdornment: (
                                    <InputAdornment position="start">
                                        <SearchIcon sx={{ color: '#94a3b8', fontSize: '20px' }} />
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
                </Box>

                <TableContainer
                    sx={{
                        maxHeight: 500,
                        overflowY: 'auto',
                        overflowX: 'auto',
                        borderRadius: '12px',
                        border: '1px solid #eaedf2',
                        backgroundColor: '#ffffff',
                        boxShadow: 'none',
                        '&::-webkit-scrollbar': { width: '6px', height: '6px' },
                        '&::-webkit-scrollbar-thumb': { backgroundColor: '#cbd5e1', borderRadius: '10px' },
                        '&::-webkit-scrollbar-track': { backgroundColor: '#f1f5f9', borderRadius: '10px' }
                    }}
                >
                    <Table stickyHeader>
                        <TableHead>
                            <TableRow>
                                <TableCell sx={{ fontWeight: 600, fontSize: '11px', color: '#50575e', backgroundColor: '#f8fafc', py: 2, borderBottom: '1px solid #eaedf2', textTransform: 'uppercase', letterSpacing: '0.5px', minWidth: '150px' }}>
                                    Form Name
                                </TableCell>
                                <TableCell sx={{ fontWeight: 600, fontSize: '11px', color: '#50575e', backgroundColor: '#f8fafc', py: 2, borderBottom: '1px solid #eaedf2', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                                    ShortCode
                                </TableCell>
                                <TableCell sx={{ fontWeight: 600, fontSize: '11px', color: '#50575e', backgroundColor: '#f8fafc', py: 2, borderBottom: '1px solid #eaedf2', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                                    Credential Name
                                </TableCell>
                                <TableCell sx={{ fontWeight: 600, fontSize: '11px', color: '#50575e', backgroundColor: '#f8fafc', py: 2, borderBottom: '1px solid #eaedf2', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                                    Form Type
                                </TableCell>
                                <TableCell align="center" sx={{ fontWeight: 600, fontSize: '11px', color: '#50575e', backgroundColor: '#f8fafc', py: 2, borderBottom: '1px solid #eaedf2', textTransform: 'uppercase', letterSpacing: '0.5px', minWidth: '100px' }}>
                                    Actions
                                </TableCell>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {filteredData.length > 0 ? (
                                filteredData.map((row: any, index: any) => (
                                    <TableRow key={index} sx={{ '&:hover': { backgroundColor: '#f8fafc' }, transition: 'background-color 0.2s' }}>
                                        <TableCell sx={{ 
                                            fontWeight: 600, 
                                            color: '#1d2327', 
                                            fontSize: '13px', 
                                            borderBottom: '1px solid #eaedf2',
                                            maxWidth: '220px',
                                            whiteSpace: 'nowrap',
                                            overflow: 'hidden',
                                            textOverflow: 'ellipsis'
                                        }} title={row.form_name || "-"}>
                                            {row.form_name || "-"}
                                        </TableCell>
                                        <TableCell sx={{ borderBottom: '1px solid #eaedf2' }}>
                                            <code style={{ background: '#f8fafc', padding: '4px 8px', borderRadius: '6px', fontSize: '11px', color: '#3858e9', border: '1px solid #eaedf2' }}>{row.shortcode || "-"}</code>
                                        </TableCell>
                                        <TableCell sx={{ color: '#50575e', fontSize: '13px', fontWeight: 500, borderBottom: '1px solid #eaedf2' }}>{row.credential_name || "-"}</TableCell>
                                        <TableCell sx={{ borderBottom: '1px solid #eaedf2' }}>
                                            <Chip
                                                label={row.form_type || "-"}
                                                size="small"
                                                sx={{
                                                    backgroundColor: row.form_type === "DEFAULT_FORM" ? '#ecfdf5' : '#f0f6ff',
                                                    color: row.form_type === "DEFAULT_FORM" ? '#10b981' : '#3858e9',
                                                    fontWeight: 600,
                                                    borderRadius: '6px',
                                                    fontSize: '11px',
                                                    border: `1px solid ${row.form_type === "DEFAULT_FORM" ? '#a7f3d0' : '#d0e3ff'}`
                                                }}
                                            />
                                        </TableCell>
                                        <TableCell align="center" sx={{ borderBottom: '1px solid #eaedf2' }}>
                                            <IconButton
                                                size="small"
                                                sx={{ color: '#3858e9', mr: 1, '&:hover': { backgroundColor: '#f8fafc' } }}
                                                onClick={() => handleEdit(row.form_id)}
                                            >
                                                <Edit fontSize="small" />
                                            </IconButton>
                                            <IconButton
                                                size="small"
                                                sx={{ color: '#ef4444', '&:hover': { backgroundColor: '#fef2f2', color: '#dc2626' } }}
                                                disabled={row.form_type === "DEFAULT_FORM"}
                                                onClick={() => {
                                                    setFormToDelete(row.form_id);
                                                    setOpenDeleteDialog(true);
                                                }}
                                            >
                                                <Delete fontSize="small" />
                                            </IconButton>
                                        </TableCell>
                                    </TableRow>
                                ))
                            ) : (
                                <TableRow>
                                    <TableCell colSpan={5} align="center" sx={{ py: 8 }}>
                                        <Box sx={{ opacity: 0.7 }}>
                                            <SearchIcon sx={{ fontSize: 48, mb: 1, color: '#9ca3af' }} />
                                            <Typography variant="body1" sx={{ color: '#50575e', fontWeight: 500, fontSize: '13px' }}>
                                                No forms found. Click "Add New Form" to get started!
                                            </Typography>
                                        </Box>
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </TableContainer>
            </Box>
            <Dialog
                open={openDeleteDialog}
                onClose={() => setOpenDeleteDialog(false)}
                maxWidth="xs"
                fullWidth
                PaperProps={{
                    sx: {
                        borderRadius: 2,
                        p: 2,
                        width: '320px',
                        textAlign: 'center',
                    },
                }}
            >
                <Box sx={{ display: 'flex', justifyContent: 'center', mb: 1 }}>
                    <WarningAmberRoundedIcon sx={{ color: '#f57c00', fontSize: 40 }} />
                </Box>

                <Typography variant="h6" sx={{ fontWeight: 'bold', mb: 1 }}>
                    Delete this form?
                </Typography>

                <Typography variant="body2" sx={{ mb: 2, color: 'text.secondary' }}>
                    This action is <strong>permanent</strong> and cannot be undone.
                </Typography>

                <Box
                    sx={{
                        display: 'flex',
                        justifyContent: 'space-between',
                        mt: 2,
                    }}
                >
                    <Button
                        onClick={() => setOpenDeleteDialog(false)}
                        variant="outlined"
                        size="small"
                    >
                        Cancel
                    </Button>
                    <Button
                        onClick={() => handleDelete(formToDelete)}
                        variant="contained"
                        color="error"
                        size="small"
                    >
                        Delete
                    </Button>
                </Box>

            </Dialog>

            <Snackbar
                open={snackbarOpen}
                autoHideDuration={3000}
                onClose={() => setSnackbarOpen(false)}
                anchorOrigin={{ vertical: 'top', horizontal: 'right' }} // ✅ top-right
            >
                <Alert
                    onClose={() => setSnackbarOpen(false)}
                    severity={snackbarSeverity}
                    sx={{ width: '100%' }}
                >
                    {snackbarMessage}
                </Alert>
            </Snackbar>


        </>
    );
}

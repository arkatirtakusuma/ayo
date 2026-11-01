// Alpine.js — untuk form interaktif (konsep kampung, radio mode, dll)
window.Alpine = Alpine;
Alpine.start();

import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';

window.TomSelect = TomSelect;

import Alpine from 'alpinejs';
import {
    createIcons,
    // Navigation
    Search, ArrowRight, ArrowUp, ArrowLeft, ArrowDown,
    ChevronDown, ChevronUp, ChevronLeft, ChevronRight, ChevronsUpDown,
    Menu, X, Plus, Trash2, Edit, Download, Upload, Filter, ExternalLink,
    // Hero & section
    Sparkles, Eye, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle2, AlertCircle, AlertTriangle, Info,
    // Fitur
    MapPin, Clock, MessageCircle,
    // Form & auth
    Mail, Lock, KeyRound, Phone, User, Users,
    // Operator dashboard
    Inbox, FileText, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, LogOut, LayoutDashboard, FolderOpen, BookOpen, Book,
    TrendingUp, TrendingDown, ArrowUpDown, Calendar, Target, Tags,
    ArrowDownToLine, BellOff, FileCheck, XCircle, ArrowRightCircle,
    Undo2, Briefcase, Printer, Cpu,
    // Utility
    Loader2, MapPinned, Camera, Image, Save,
} from 'lucide';

const icons = {
    Search, ArrowRight, ArrowUp, ArrowLeft, ArrowDown,
    ChevronDown, ChevronUp, ChevronLeft, ChevronRight, ChevronsUpDown,
    Menu, X, Plus, Trash2, Edit, Download, Upload, Filter, ExternalLink,
    Sparkles, Eye, ShieldCheck, PenLine, Send, MessageSquare,
    Check, CheckCircle2, AlertCircle, AlertTriangle, Info,
    MapPin, Clock, MessageCircle,
    Mail, Lock, KeyRound, Phone, User, Users,
    Inbox, FileText, BarChart3, Map, Settings, HelpCircle, Bell,
    Sun, Moon, LogOut, LayoutDashboard, FolderOpen, BookOpen, Book,
    TrendingUp, TrendingDown, ArrowUpDown, Calendar, Target, Tags,
    ArrowDownToLine, BellOff, FileCheck, XCircle, ArrowRightCircle,
    Undo2, Briefcase, Printer, Cpu,
    Loader2, MapPinned, Camera, Image, Save,
};

// Lucide icons
document.addEventListener('DOMContentLoaded', function() {
    createIcons({ icons });
});